<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Data awal: akun karyawan PT Usaha Adi Sanggoro dari database/data-awal/karyawan.csv
 * (diimpor lewat perintah resmi asdrive:impor-pengguna: kata sandi di-hash, nomor telepon dinormalkan).
 *
 * - Aman dijalankan berulang: akun yang ID Karyawan/emailnya sudah ada dilewati (tidak ditimpa).
 * - Hanya akun. TIDAK ada kendaraan, peminjaman, atau data contoh lain; kendaraan diisi admin lewat panel.
 * - Jika berkas CSV tidak ada, seeder tidak membuat apa pun.
 * Jalankan: php artisan migrate --seed --force   (atau)   php artisan db:seed --force
 */
class DatabaseSeeder extends Seeder
{
    public const BERKAS = 'data-awal/karyawan.csv';

    public function run(): void
    {
        $berkas = database_path(self::BERKAS);

        if (! is_file($berkas)) {
            $this->command?->warn('Berkas data awal tidak ditemukan ('.self::BERKAS.'): tidak ada akun yang dibuat.');

            return;
        }

        $kode = Artisan::call('asdrive:impor-pengguna', ['berkas' => $berkas]);
        $this->command?->getOutput()->write(Artisan::output());

        if ($kode !== 0) {
            throw new \RuntimeException('Impor data awal karyawan gagal. Periksa pesan di atas (tidak ada akun yang diubah).');
        }
    }
}
