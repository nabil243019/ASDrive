# Pemetaan Istilah (Domain)

Brief proyek memakai istilah generik. Pemetaan ke ASDrive:

| Istilah brief | Di ASDrive |
|---|---|
| Job / tugas | **Peminjaman kendaraan** (`bookings`) |
| Pelanggan, layanan | **Tidak ada** dalam domain ini; tidak ada tabel/menu untuk keduanya |
| Teknisi/karyawan | Pengguna berperan `technician` (memakai **aplikasi web `/app`**) |
| Admin | Pengguna berperan `admin` (panel web `/admin` + API admin) |
| Rute terencana | `planned_routes` per peminjaman, dibuat admin |

Status peminjaman: `pending` (menunggu), `approved` (disetujui), `rejected` (ditolak), `cancelled` (dibatalkan), `in_use` (sedang digunakan, sampai dikembalikan), `completed` (selesai). Status lama `late` sudah dihapus.

Istilah penting: **tanggal ambil** (satu-satunya tanggal peminjaman; tanpa jam dan tanpa tanggal kembali), **QR pengembalian** (kode di pos satpam yang wajib dipindai saat mengembalikan), **ganti tujuan** (pindah tujuan di tengah perjalanan), **tujuan yang sering dikunjungi** (riwayat tujuan per pengguna), **retensi 7 hari** (foto dan jejak lokasi dihapus 7 hari setelah selesai; ringkasan tetap).
