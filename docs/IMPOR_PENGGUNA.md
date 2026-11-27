# Impor Akun Karyawan dari Excel/CSV

Untuk mengisi (atau mengganti) seluruh akun sekaligus tanpa mengetik satu per satu di panel admin.

## Aturan login
- Karyawan masuk dengan **Email atau ID Karyawan** (kolom yang sama di panel web dan aplikasi).
- Email **boleh kosong** bila ID Karyawan diisi. Akun tanpa email tidak menerima email dan tidak bisa memakai "Lupa kata sandi" lewat email; kata sandinya diatur ulang oleh admin lewat menu Daftar Pengguna → Ubah.
- ID Karyawan tidak boleh memuat tanda `@` dan tidak boleh kembar. Email bisa ditambahkan kapan saja lewat Daftar Pengguna → Ubah.

## Format berkas CSV
Di Excel: **File → Simpan Sebagai → CSV (pemisah koma/titik koma)**. Baris pertama adalah judul kolom (urutan bebas):

| Kolom | Isi |
|---|---|
| `nama` | Nama lengkap (wajib) |
| `telepon` | Nomor telepon (wajib untuk karyawan). `(+62)812-3456-7890` otomatis menjadi `081234567890` |
| `id_karyawan` | Mis. `EMP-001` (wajib bila email kosong) |
| `peran` | `Admin` atau `User` (User = teknisi/karyawan) |
| `kata_sandi` | Kata sandi awal (minimal 6 karakter; disimpan terenkripsi) |
| `email` | Opsional |

## Menjalankan (di folder `admin-panel`)
1. **Backup database dulu** (mis. `mysqldump -u root -p nama_db > cadangan.sql`).
2. Pastikan migrasi terbaru sudah jalan: `php artisan migrate`.
3. Uji tanpa mengubah apa pun: `php artisan asdrive:impor-pengguna data-karyawan.csv --ganti-semua --uji`
4. Jalankan sungguhan: `php artisan asdrive:impor-pengguna data-karyawan.csv --ganti-semua` lalu ketik `HAPUS`.
   - `--ganti-semua` menghapus **semua akun lama beserta peminjaman, foto, pengambilan/pengembalian, data pelacakan, dan notifikasinya**. Kendaraan dan pengaturan tetap. Catatan log lama tetap ada tanpa nama pelaku.
   - Tanpa `--ganti-semua`, perintah hanya **menambah** akun baru dan melewati yang ID Karyawan/emailnya sudah ada.
   - Semuanya dibatalkan bila ada satu baris CSV yang salah (pesan menyebut nomor barisnya), atau bila CSV tidak memuat Admin.
5. **Hapus berkas CSV** setelah selesai (berisi kata sandi) dan jangan menaruhnya di repositori. (Berkas data awal `database/data-awal/karyawan.csv` adalah pengecualian yang disengaja agar `migrate --seed` memuat akun; ia ada di `.gitignore` dan sebaiknya juga dihapus dari server setelah dipakai.)

Semua akun yang diimpor langsung aktif dan berstatus disetujui. Kata sandi di bawah 10 karakter tetap diterima oleh impor (aturan 10 karakter hanya berlaku di formulir panel dan aplikasi), jadi minta karyawan menggantinya setelah masuk pertama.
