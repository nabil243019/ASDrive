# Checklist Sebelum Produksi

Checklist ini disalin dan diringkas dari kriteria lulus sebelum produksi pada PRD ASDrive. Tandai setelah benar-benar diuji.

- [ ] Seluruh alur peminjaman diuji pada HP Android nyata melalui HTTPS.
- [ ] Seluruh alur peminjaman diuji pada iPhone nyata melalui HTTPS.
- [ ] Kamera dan GPS berfungsi pada perangkat nyata.
- [ ] Web Push diterima pada perangkat nyata.
- [ ] Notifikasi Web Push membuka halaman yang benar.
- [ ] Prosedur cadangan dan pemulihan database diuji sesuai `BACKUP_RESTORE.md`.
- [ ] Scheduler berjalan pada server produksi.
- [ ] Antrean/queue worker berjalan pada server produksi.
- [ ] Berkas CSV akun awal dihapus dari server setelah impor.
- [ ] Semua kata sandi awal telah diganti.
- [ ] UAT dilakukan dengan sedikitnya satu admin dan beberapa teknisi.
- [ ] Tinjauan keamanan independen dilakukan.

## Hal yang masih menunggu keputusan atau informasi

- [ ] Kebijakan kata sandi awal 8 karakter vs minimum 10 karakter diputuskan ASNET.
- [ ] Vendor GPS dan dokumentasi API diperoleh.
- [ ] Kebijakan QR pos satpam tetap atau berganti berkala diputuskan.
- [ ] Kebijakan pengembalian di luar radius 500 m diputuskan.
- [ ] Masa simpan ringkasan peminjaman ditetapkan.
- [ ] Domain HTTPS dan lokasi server ditetapkan.
- [ ] Kebijakan penggunaan HP pribadi dan persetujuan pelacakan lokasi dikonfirmasi.

> Checklist ini bukan bukti bahwa pengujian telah dilakukan. Isi berdasarkan hasil pemeriksaan aktual.
