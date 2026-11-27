# Data awal akun karyawan

`karyawan.csv` berisi 18 akun (3 Admin, 15 User/teknisi) milik PT Usaha Adi Sanggoro. Berkas ini dimuat oleh
`php artisan migrate --seed --force` atau `php artisan db:seed --force` (lewat perintah `asdrive:impor-pengguna`).

- Login memakai **ID Karyawan** (kolom `email` sengaja kosong) dan `kata_sandi` dari berkas ini.
- **Berkas ini memuat kata sandi awal dalam teks biasa.** Jangan dimasukkan ke git atau dibagikan (sudah ada di `.gitignore`).
  Setelah semua orang masuk dan mengganti kata sandi, **hapus berkas ini dari server**.
- Aman dijalankan ulang: akun yang sudah ada dilewati. Mengganti kata sandi akun yang sudah ada dilakukan lewat
  Daftar Pengguna → Ubah, bukan lewat berkas ini.
- Format kolom: lihat `docs/IMPOR_PENGGUNA.md`.
