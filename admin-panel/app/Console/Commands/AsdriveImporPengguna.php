<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Impor akun karyawan dari berkas CSV (hasil "Simpan sebagai CSV" dari Excel).
 *
 * Kolom (baris pertama = judul, urutan bebas, pemisah koma atau titik koma):
 *   nama, telepon, id_karyawan, peran, kata_sandi, email (opsional)
 * Peran: Admin / User (User = teknisi/karyawan).
 *
 * Berkas CSV berisi kata sandi, jadi JANGAN disimpan di repositori atau dibagikan; hapus setelah impor.
 */
class AsdriveImporPengguna extends Command
{
    /** Nama lama (sebelum berganti nama menjadi ASDrive) tetap berlaku agar panduan lama tidak rusak. */
    protected $aliases = ['adidrive:impor-pengguna'];

    protected $signature = 'asdrive:impor-pengguna
        {berkas : Jalur berkas CSV}
        {--ganti-semua : HAPUS semua akun lama beserta data peminjamannya (kendaraan tetap), lalu buat akun dari CSV}
        {--uji : Hanya periksa dan tampilkan rencana, tidak mengubah apa pun}
        {--ya : Lewati pertanyaan konfirmasi}';

    protected $description = 'Impor akun karyawan dari CSV; opsional mengganti semua akun lama.';

    private const HEADERS = [
        'nama' => ['nama', 'nama lengkap', 'name'],
        'telepon' => ['telepon', 'nomor telepon', 'no telepon', 'phone', 'hp'],
        'id_karyawan' => ['id_karyawan', 'id karyawan', 'idkaryawan', 'employee_id', 'nik'],
        'peran' => ['peran', 'role'],
        'kata_sandi' => ['kata_sandi', 'kata sandi', 'password', 'sandi'],
        'email' => ['email', 'e-mail'],
    ];

    public function handle(AuditLogger $audit): int
    {
        $path = (string) $this->argument('berkas');
        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Berkas tidak ditemukan atau tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }

        [$rows, $errors] = $this->readRows($path);
        if ($errors) {
            $this->error('Berkas CSV belum benar. Tidak ada yang diubah. Perbaiki hal berikut lalu jalankan lagi:');
            foreach ($errors as $e) {
                $this->line('  - '.$e);
            }

            return self::FAILURE;
        }

        $replace = (bool) $this->option('ganti-semua');
        $dry = (bool) $this->option('uji');

        if ($replace && ! collect($rows)->contains(fn ($r) => $r['role'] === UserRole::Admin)) {
            $this->error('CSV tidak memuat satu pun Admin. Menghapus semua akun lama tanpa admin baru akan mengunci panel admin. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $admins = collect($rows)->where('role', UserRole::Admin)->count();
        $weak = collect($rows)->filter(fn ($r) => mb_strlen($r['password']) < 10)->count();
        $this->info(count($rows)." akun valid di CSV ({$admins} admin, ".(count($rows) - $admins).' karyawan).');
        if ($weak > 0) {
            $this->warn("{$weak} akun memakai kata sandi di bawah 10 karakter (standar aplikasi). Akun tetap dibuat sesuai CSV; sarankan karyawan menggantinya setelah masuk.");
        }

        $plan = $this->deletionPlan();
        if ($replace) {
            $this->line('Yang akan DIHAPUS bila dijalankan dengan --ganti-semua:');
            foreach ($plan as $label => $n) {
                $this->line(sprintf('  - %-34s %d', $label, $n));
            }
            $this->line('  (Data kendaraan dan pengaturan tetap. Catatan log lama tetap ada, tanpa nama pelaku.)');
        } else {
            $existing = User::query()->count();
            $this->line("Mode tambah: {$existing} akun lama dibiarkan; baris CSV yang ID Karyawan/email-nya sudah ada akan dilewati.");
        }

        if ($dry) {
            $this->info('Mode uji: tidak ada perubahan yang disimpan.');

            return self::SUCCESS;
        }

        if ($replace && ! $this->option('ya')) {
            $this->warn('PASTIKAN database sudah dibackup (mis. mysqldump). Penghapusan tidak bisa dibatalkan.');
            if ($this->ask('Ketik HAPUS (huruf besar) untuk melanjutkan') !== 'HAPUS') {
                $this->error('Dibatalkan. Tidak ada yang diubah.');

                return self::FAILURE;
            }
        }

        $photoPaths = [];
        $created = 0;
        $skipped = [];

        DB::transaction(function () use ($replace, $rows, &$photoPaths, &$created, &$skipped) {
            if ($replace) {
                $photoPaths = $this->wipeOldAccounts();
            }
            foreach ($rows as $r) {
                $exists = User::query()
                    ->where('employee_id', $r['employee_id'])
                    ->when($r['email'], fn ($q) => $q->orWhere('email', $r['email']))
                    ->exists();
                if ($exists) {
                    $skipped[] = $r['name'].' ('.$r['employee_id'].')';

                    continue;
                }
                $u = new User(['name' => $r['name'], 'email' => $r['email'], 'phone' => $r['phone'], 'employee_id' => $r['employee_id']]);
                $u->password = $r['password']; // dicast 'hashed' oleh model
                $u->role = $r['role'];
                $u->is_active = true;
                $u->approval_status = 'approved';
                $u->registered_via = 'admin';
                $u->email_verified_at = now();
                $u->approved_at = now();
                $u->save();
                $created++;
            }
        });

        if ($photoPaths) {
            $disk = Storage::disk(config('asdrive.uploads.disk'));
            foreach ($photoPaths as $p) {
                try {
                    $disk->delete($p);
                } catch (\Throwable) {
                    // Berkas foto yang sudah tidak ada tidak menghentikan impor.
                }
            }
        }

        $audit->log('users.imported', null, null, ['created' => $created, 'skipped' => count($skipped), 'replaced_all' => $replace]);

        $this->info("Selesai: {$created} akun dibuat".($replace ? ', semua akun lama dihapus.' : '.'));
        foreach ($skipped as $s) {
            $this->warn('Dilewati (sudah ada): '.$s);
        }
        $this->line('Hapus berkas CSV ini dari komputer/server karena memuat kata sandi.');

        return self::SUCCESS;
    }

    /**
     * @return array{0: list<array<string,mixed>>, 1: list<string>}
     */
    private function readRows(string $path): array
    {
        $raw = file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
        $lines = preg_split('/\r\n|\n|\r/', trim((string) $raw)) ?: [];
        if (count($lines) < 2) {
            return [[], ['Berkas kosong atau hanya berisi judul kolom.']];
        }

        $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $head = array_map(fn ($h) => mb_strtolower(trim((string) $h)), str_getcsv($lines[0], $delim));

        $map = [];
        foreach (self::HEADERS as $key => $aliases) {
            foreach ($head as $i => $h) {
                if (in_array($h, $aliases, true)) {
                    $map[$key] = $i;
                    break;
                }
            }
        }
        $errors = [];
        foreach (['nama', 'id_karyawan', 'peran', 'kata_sandi'] as $need) {
            if (! isset($map[$need])) {
                $errors[] = "Kolom \"{$need}\" tidak ditemukan di baris judul.";
            }
        }
        if ($errors) {
            return [[], $errors];
        }

        $rows = [];
        $seenId = [];
        $seenEmail = [];
        foreach (array_slice($lines, 1) as $n => $line) {
            if (trim($line) === '' || trim($line, $delim.' ') === '') {
                continue;
            }
            $no = $n + 2; // nomor baris di berkas
            $c = str_getcsv($line, $delim);
            $get = fn (string $k) => isset($map[$k]) ? trim((string) ($c[$map[$k]] ?? '')) : '';

            $name = $get('nama');
            $eid = $get('id_karyawan');
            $email = mb_strtolower($get('email'));
            $pass = (string) ($c[$map['kata_sandi']] ?? '');
            $roleTxt = mb_strtolower($get('peran'));
            $phone = $this->normalizePhone($get('telepon'));

            if ($name === '' || mb_strlen($name) > 120) {
                $errors[] = "Baris {$no}: nama kosong atau lebih dari 120 karakter.";
            }
            if ($eid === '' && $email === '') {
                $errors[] = "Baris {$no} ({$name}): ID karyawan dan email kosong; salah satunya wajib agar bisa masuk.";
            }
            if ($eid !== '' && (str_contains($eid, '@') || mb_strlen($eid) > 40)) {
                $errors[] = "Baris {$no} ({$name}): ID karyawan tidak boleh memuat @ atau lebih dari 40 karakter.";
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Baris {$no} ({$name}): format email tidak valid.";
            }
            if (trim($pass) === '' || mb_strlen($pass) < 6 || mb_strlen($pass) > 200) {
                $errors[] = "Baris {$no} ({$name}): kata sandi kosong atau kurang dari 6 karakter.";
            }
            $role = match ($roleTxt) {
                'admin', 'administrator' => UserRole::Admin,
                'user', 'teknisi', 'karyawan', 'technician' => UserRole::Technician,
                default => null,
            };
            if (! $role) {
                $errors[] = "Baris {$no} ({$name}): peran \"{$get('peran')}\" tidak dikenal (pakai Admin atau User).";
            }
            if ($phone !== null && ! preg_match('/^\+?[0-9][0-9\s\-()]{7,}$/', $phone)) {
                $errors[] = "Baris {$no} ({$name}): nomor telepon tidak valid.";
            }
            if ($role === UserRole::Technician && ($phone === null || $phone === '')) {
                $errors[] = "Baris {$no} ({$name}): nomor telepon karyawan wajib diisi.";
            }
            $kid = mb_strtolower($eid);
            if ($eid !== '' && isset($seenId[$kid])) {
                $errors[] = "Baris {$no} ({$name}): ID karyawan {$eid} kembar dengan baris {$seenId[$kid]}.";
            }
            if ($email !== '' && isset($seenEmail[$email])) {
                $errors[] = "Baris {$no} ({$name}): email kembar dengan baris {$seenEmail[$email]}.";
            }
            if ($eid !== '') {
                $seenId[$kid] = $no;
            }
            if ($email !== '') {
                $seenEmail[$email] = $no;
            }

            $rows[] = ['name' => $name, 'phone' => $phone ?: null, 'employee_id' => $eid !== '' ? $eid : null, 'email' => $email !== '' ? $email : null, 'password' => $pass, 'role' => $role];
        }

        if (! $rows && ! $errors) {
            $errors[] = 'Tidak ada baris data.';
        }

        return [$rows, $errors];
    }

    /** "(+62)8954-1108-5522" dan "+62 8954 1108 5522" menjadi "0895411085522"; nomor lokal hanya dibersihkan. */
    private function normalizePhone(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $v) ?? '';
        if (preg_match('/^\(?\+?62\)?/', $v) && str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits !== '' ? $digits : $v;
    }

    /** @return array<string,int> */
    private function deletionPlan(): array
    {
        $count = fn (string $t) => Schema::hasTable($t) ? (int) DB::table($t)->count() : 0;

        return [
            'Akun pengguna' => $count('users'),
            'Peminjaman' => $count('bookings'),
            'Foto kendaraan (berkas ikut dihapus)' => $count('vehicle_photos'),
            'Pengambilan + pengembalian' => $count('vehicle_checkouts') + $count('vehicle_checkins'),
            'Data pelacakan perjalanan' => $count('trip_tracks') + $count('trip_locations') + $count('trip_alerts'),
            'Notifikasi + riwayat pengiriman' => $count('app_notifications') + $count('notification_deliveries'),
        ];
    }

    /**
     * Hapus data yang terikat akun lama dengan urutan yang menghormati kunci asing.
     *
     * @return list<string> jalur foto yang harus dihapus dari penyimpanan setelah transaksi berhasil
     */
    private function wipeOldAccounts(): array
    {
        $photos = Schema::hasTable('vehicle_photos') ? DB::table('vehicle_photos')->pluck('path')->filter()->all() : [];

        $order = [
            'trip_alert_events', 'trip_alerts', 'trip_locations', 'trip_tracks',
            'planned_route_points', 'planned_routes',
            'vehicle_photos', 'vehicle_checkins', 'vehicle_checkouts',
            'booking_extensions', 'booking_status_histories',
            'notification_deliveries', 'app_notifications',
            'bookings',
            'device_tokens', 'push_subscriptions', 'personal_access_tokens', 'password_reset_tokens', 'sessions',
            'users',
        ];
        foreach ($order as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        return array_values($photos);
    }
}
