<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pengaturan sistem yang dapat diubah administrator.
 * Nilai di tabel system_settings menimpa nilai default di config/asdrive.php.
 */
class Settings
{
    /**
     * Definisi pengaturan: kunci => [tipe, label, kunci config default, bantuan]
     *
     * @return array<string, array{type: string, label: string, default: string, help: string, group: string}>
     */
    public static function definitions(): array
    {
        return [
            'booking.pending_blocks_schedule' => ['type' => 'bool', 'label' => 'Pesanan menunggu persetujuan menahan kendaraan', 'default' => 'asdrive.booking.pending_blocks_schedule', 'help' => 'Jika aktif, kendaraan yang sudah diajukan seseorang (walau belum disetujui) tidak dapat dipilih orang lain.', 'group' => 'Peminjaman'],
            'booking.max_advance_days' => ['type' => 'int', 'label' => 'Tanggal ambil paling jauh (hari dari hari ini)', 'default' => 'asdrive.booking.max_advance_days', 'help' => 'Karyawan tidak dapat memilih tanggal ambil lebih jauh dari ini. 0 = tanpa batas.', 'group' => 'Peminjaman'],
            'return.office_radius_m' => ['type' => 'int', 'label' => 'Radius kantor saat pindai QR pengembalian (meter)', 'default' => 'asdrive.return.office_radius_m', 'help' => 'Saat memindai QR di pos satpam, posisi ponsel dibandingkan dengan titik kantor. Di luar radius ini laporan pengembalian diberi tanda peringatan untuk admin.', 'group' => 'Pengembalian (QR Satpam)'],
            'return.require_office_location' => ['type' => 'bool', 'label' => 'Tolak pengembalian bila ponsel jauh dari kantor', 'default' => 'asdrive.return.require_office_location', 'help' => 'Aktif: pengembalian ditolak bila posisi ponsel di luar radius kantor. Nonaktif (bawaan): tetap diterima, tetapi diberi tanda peringatan di panel admin. Aktifkan setelah koordinat kantor di Pengaturan sudah dicek benar.', 'group' => 'Pengembalian (QR Satpam)'],
            'retention.detail_days' => ['type' => 'int', 'label' => 'Simpan detail riwayat peminjaman (hari)', 'default' => 'asdrive.retention.detail_days', 'help' => 'Setelah peminjaman selesai/ditolak/dibatalkan lewat dari batas ini, foto odometer dan jejak lokasinya dihapus. Ringkasan (siapa, kendaraan, tanggal, tujuan, odometer) tetap ada untuk laporan. Aplikasi karyawan hanya menampilkan riwayat sebatas ini. 0 = tidak pernah dihapus.', 'group' => 'Retensi Data'],
            'office.name' => ['type' => 'string', 'label' => 'Nama kantor (titik awal tetap)', 'default' => 'asdrive.office.name', 'help' => 'Titik awal semua peminjaman. Karyawan tidak dapat mengubahnya.', 'group' => 'Lokasi Kantor'],
            'office.address' => ['type' => 'string', 'label' => 'Alamat kantor', 'default' => 'asdrive.office.address', 'help' => 'Ditampilkan sebagai titik awal pada formulir dan detail peminjaman.', 'group' => 'Lokasi Kantor'],
            'office.lat' => ['type' => 'string', 'label' => 'Lintang (latitude) kantor', 'default' => 'asdrive.office.lat', 'help' => 'Contoh: -6.5873. Nilai bawaan hanya perkiraan; periksa di Google Maps (klik kanan titik kantor, salin angka pertama) lalu isi di sini. Dipakai untuk menghitung jarak rute.', 'group' => 'Lokasi Kantor'],
            'office.lng' => ['type' => 'string', 'label' => 'Bujur (longitude) kantor', 'default' => 'asdrive.office.lng', 'help' => 'Contoh: 106.7985 (angka kedua dari Google Maps).', 'group' => 'Lokasi Kantor'],
            'tracking.arrival_radius_m' => ['type' => 'int', 'label' => 'Radius dianggap sudah tiba di tujuan (meter)', 'default' => 'asdrive.tracking.arrival_radius_m', 'help' => 'Bila ponsel peminjam berada dalam radius ini dari titik tujuan, pelacakan berhenti otomatis dan admin mendapat laporan tiba.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.silence_minutes' => ['type' => 'int', 'label' => 'Sinyal lokasi dianggap hilang setelah (menit)', 'default' => 'asdrive.tracking.silence_minutes', 'help' => 'Tidak ada data dari ponsel selama ini (aplikasi ditutup paksa, ponsel mati, atau tanpa sinyal) memicu peringatan.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.start_wait_minutes' => ['type' => 'int', 'label' => 'Batas menunggu lokasi dinyalakan setelah kendaraan diambil (menit)', 'default' => 'asdrive.tracking.start_wait_minutes', 'help' => 'Peminjam yang belum menyalakan lokasi setelah batas ini memicu peringatan. 0 = nonaktif.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.location_off_repeat_seconds' => ['type' => 'int', 'label' => 'Jeda alarm saat lokasi dimatikan (detik)', 'default' => 'asdrive.tracking.location_off_repeat_seconds', 'help' => 'Ponsel berbunyi berulang dengan jeda ini sampai lokasi dinyalakan kembali.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.send_interval_seconds' => ['type' => 'int', 'label' => 'Interval kirim lokasi dari ponsel (detik)', 'default' => 'asdrive.tracking.send_interval_seconds', 'help' => 'Makin kecil makin halus peta Lacak Kendaraan, tetapi makin boros baterai dan kuota. Standar 5 detik (batas terendah 5); panel admin juga memperbarui peta setiap 5 detik.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.idle_radius_m' => ['type' => 'int', 'label' => 'Radius dianggap diam di tempat (meter)', 'default' => 'asdrive.tracking.idle_radius_m', 'help' => 'Titik lokasi dalam radius ini dianggap tempat yang sama.', 'group' => 'Pelacakan Perjalanan'],
            'tracking.idle_speed_kph' => ['type' => 'int', 'label' => 'Kecepatan maksimum saat dianggap diam (km/jam)', 'default' => 'asdrive.tracking.idle_speed_kph', 'help' => 'Di atas kecepatan ini kendaraan dianggap bergerak.', 'group' => 'Pelacakan Perjalanan'],
        ];
    }

    public static function get(string $key, mixed $fallback = null): mixed
    {
        $definition = self::definitions()[$key] ?? null;

        $default = $definition
            ? (str_contains($definition['default'], '.') ? config($definition['default']) : $definition['default'])
            : $fallback;

        try {
            $stored = self::all();
        } catch (Throwable) {
            return $default;
        }

        if (! array_key_exists($key, $stored) || $stored[$key] === null) {
            return $default;
        }

        return self::cast($definition['type'] ?? 'string', $stored[$key]);
    }

    /** @return array{name: string, address: string, lat: float|null, lng: float|null} */
    public static function office(): array
    {
        $lat = trim((string) self::get('office.lat', ''));
        $lng = trim((string) self::get('office.lng', ''));

        return [
            'name' => (string) self::get('office.name', ''),
            'address' => (string) self::get('office.address', ''),
            'lat' => is_numeric($lat) ? (float) $lat : null,
            'lng' => is_numeric($lng) ? (float) $lng : null,
        ];
    }

    /**
     * Token rahasia di QR pos satpam. Dibuat otomatis saat pertama diminta; admin dapat membuat ulang
     * (QR lama yang sudah dicetak menjadi tidak berlaku).
     */
    /**
     * Token QR pengembalian. SENGAJA dibaca langsung dari basis data, tidak lewat cache pengaturan (60 dtk):
     * ini data keamanan yang jarang dibaca, dan cache basi (mis. sesudah basis data direset/dipulihkan) tidak boleh
     * membuat halaman QR menampilkan token yang berbeda dari yang dipakai server saat memverifikasi.
     */
    public static function returnQrToken(): string
    {
        $row = SystemSetting::firstOrNew(['key' => 'return.qr_token']);
        if (strlen((string) $row->value) < 24) {
            $row->value = bin2hex(random_bytes(16));
            $row->save();
            Cache::forget('asdrive.settings');
        }

        return (string) $row->value;
    }

    public static function regenerateReturnQrToken(): string
    {
        $token = bin2hex(random_bytes(16));
        self::set('return.qr_token', $token);

        return $token;
    }

    public static function int(string $key): int
    {
        return (int) self::get($key, 0);
    }

    public static function bool(string $key): bool
    {
        return (bool) self::get($key, false);
    }

    public static function set(string $key, mixed $value): void
    {
        SystemSetting::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
        Cache::forget('asdrive.settings');
    }

    /** @return array<string, string|null> */
    public static function all(): array
    {
        return Cache::remember('asdrive.settings', 60, function () {
            if (! Schema::hasTable('system_settings')) {
                return [];
            }

            return SystemSetting::query()->pluck('value', 'key')->all();
        });
    }

    private static function cast(string $type, mixed $value): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => in_array((string) $value, ['1', 'true', 'on'], true),
            default => (string) $value,
        };
    }
}
