# Pelacakan Perjalanan (lokasi ponsel peminjam, lewat peramban)

ASDrive melacak kendaraan lewat **lokasi ponsel peminjam**: aplikasi web `/app` membaca GPS peramban dan mengirimnya ke server. Tidak ada alat GPS kendaraan yang dipakai sistem. Selama peminjam membawa ponselnya, posisi ponsel = posisi mobil.

> **Batasan terpenting (baca dulu):** pelacakan lewat web **hanya berjalan selama halaman ASDrive terbuka dan layar menyala**. Peramban HP menghentikan GPS web bila tab ditutup, aplikasi dimatikan, atau layar terkunci cukup lama. Ini tidak bisa seperti aplikasi Android dengan layanan latar. Server menangani kondisi ini sebagai **sinyal hilang** (lihat bawah). Saran praktis ada di bagian akhir.

## Aturan yang berlaku (revisi 21 Nov 2026)
- **Mobil sekadar berhenti tidak memicu bunyi, notifikasi, atau peringatan apa pun.** (Hanya label "Berhenti" di peta admin.) Peringatan "berhenti terlalu lama" dihapus.
- **Tetap ada:** (1) **peringatan saat lokasi dimatikan sebelum sampai tujuan**, dan (2) **notifikasi "tiba di tujuan"**.
- **Tidak ada pengingat perjalanan.**
- Kartu dasbor "Sedang berhenti" dan "Peringatan terbuka" **dihapus**. Dasbor tetap memiliki kartu "Peringatan Perjalanan" yang kini hanya berisi lokasi dimatikan/sinyal hilang/belum menyalakan lokasi.

## Alur dari sisi peminjam (aplikasi web)
1. Setelah foto odometer saat mengambil kendaraan, muncul langkah **"Nyalakan Lokasi"**. Tombolnya meminta izin lokasi peramban dan memulai pelacakan.
2. Selama halaman terbuka, bilah di atas layar menampilkan status ("Lokasi dibagikan ke kantor"). Lokasi dikirim tiap 5 detik (juga saat mobil diam, supaya server tahu ponsel masih hidup). Titik disimpan di ponsel bila offline dan dikirim ulang saat tersambung.
3. **Lokasi dimatikan / izin dicabut sebelum tiba:** layar merah dengan **bunyi + getar** berulang (tombol "Mengerti" menenangkan sementara; berulang sampai lokasi menyala), dan server **langsung** membuat peringatan kritis untuk admin.
4. **Tiba di tujuan** (dalam radius 200 m, dua titik akurat berurutan): pelacakan berhenti sendiri, muncul "Anda sudah tiba di tujuan", admin mendapat notifikasi "sudah tiba".
5. **Ganti tujuan** di tengah perjalanan menghitung ulang tujuan tiba (lihat `ALUR_PEMINJAMAN.md`).
6. Saat **dikembalikan**, pelacakan dihentikan.
Bila halaman dibuka lewat **HTTP biasa**, pelacakan tidak dapat dimulai dan layar menjelaskannya (`INSTALASI.md` bagian HTTPS).

## Alur dari sisi admin (menu **Lacak Kendaraan**)
- Peta live (Leaflet/OpenStreetMap): posisi tiap kendaraan, jarak ke tujuan, jejak perjalanan dan rute terencana. Diperbarui otomatis tiap 5 detik.
- Kartu ringkasan: perjalanan terpantau dan sedang bergerak. Daftar perjalanan menandai yang bermasalah.
- **Peringatan** (kritis berbunyi sirene di panel bila tombol bunyi aktif): lokasi dimatikan, sinyal hilang, belum menyalakan lokasi.
- Tindakan: **Telepon** (`tel:`), **Saya tangani**, **Selesaikan** (catatan wajib), **Peringatkan lewat aplikasi**, **Akhiri pelacakan** (alasan wajib).
- **Riwayat Perjalanan** dan detail peminjaman menampilkan jejak **selama 7 hari** setelah selesai; sesudahnya jejak dihapus oleh retensi (ringkasan tetap).

## Aturan (diputuskan server)
| Aturan | Nilai bawaan | Pengaturan Aplikasi (grup "Pelacakan Perjalanan") |
|---|---|---|
| Radius tiba di tujuan | 200 m, 2 titik berturut-turut, kecepatan ≤ 20 km/jam | Radius dianggap sudah tiba |
| Sinyal hilang | tidak ada data 3 menit | Sinyal lokasi dianggap hilang setelah |
| Belum menyalakan lokasi | 5 menit setelah pengambilan | Batas menunggu lokasi dinyalakan |
| Ulang alarm lokasi mati | 45 detik | Jeda alarm saat lokasi dimatikan |
| Interval kirim lokasi | 5 detik (terendah 5) | Interval kirim lokasi |
| Label bergerak/berhenti di peta | radius 60 m, kecepatan ≤ 3 km/jam | hanya untuk label peta |
`trips:monitor` (tiap menit) memeriksa sinyal hilang dan belum menyalakan lokasi, serta memicu alarm yang jatuh tempo. **Scheduler wajib berjalan.**

## Endpoint (portal memakai sesi `/app/api/...`, API memakai token `/api/...`; kontrolernya sama)
| Metode | Jalur | Fungsi |
|---|---|---|
| POST | `/bookings/{id}/tracking/start` | Mulai pelacakan; jawaban memuat pengaturan dan `should_stop` |
| POST | `/bookings/{id}/locations` | Kirim titik (`points[]`: latitude, longitude, recorded_at, accuracy_m, speed_kph), maks. 100, idempoten |
| GET | `/bookings/{id}/tracking` | Status dan alarm yang menunggu |
| POST | `/bookings/{id}/tracking/events` | `type`: `location_off`, `location_on`, `permission_denied`, `arrived`, `alarm_ack` |
Jawaban memuat `tracking` (`state`, `live`, `should_stop`, `distance_to_dest_m`, `config`) dan `alarms[]`. Alarm dibawa di jawaban sehingga tidak bergantung pada push. Galat `booking_not_active` (409) bila peminjaman tidak sedang dipakai. Admin: `GET /api/admin/tracking`, `GET /api/admin/tracking/{booking}/trail`.

## Batasan yang jujur
- **Halaman harus terbuka.** Bila peminjam menutup tab, mengunci layar lama, atau beralih aplikasi dan peramban membekukan halaman, **tidak ada lokasi masuk**; setelah 3 menit server menandai **sinyal hilang** dan admin diberi peringatan. Ponsel **tidak dapat dibunyikan** saat halaman tertutup (Web Push dapat menampilkan notifikasi bila sudah diaktifkan di HTTPS, tetapi tidak menjamin bunyi alarm).
- Mematikan lokasi dideteksi dari galat izin/GPS dan perubahan izin peramban. Pada beberapa HP, mematikan "Lokasi" di panel notifikasi terdeteksi baru saat pembacaan GPS berikutnya (beberapa detik). **Belum diuji di HP nyata**; hanya di Chromium dengan GPS dan izin tiruan.
- iPhone/Safari lebih ketat soal GPS latar belakang dan notifikasi push dibanding Chrome Android.
- Kecepatan adalah **perkiraan dari ponsel**. Peta memakai tile OpenStreetMap (butuh internet).
- "Tiba di tujuan" butuh **koordinat tujuan** (dipilih dari peta/pencarian; aplikasi mewajibkannya).
- Pelacakan berhenti saat tiba; perjalanan pulang tidak dilacak. Fitur deviasi rute dan geofence dari versi alat GPS dihapus.
- Satu peminjaman bisa dipantau dari satu perangkat dalam satu waktu secara efektif; membuka aplikasi di dua HP sekaligus akan mengirim dua aliran lokasi.

## Saran operasional
- Minta teknisi **membiarkan layar menyala dan ASDrive di depan** selama perjalanan (aplikasi meminta *Wake Lock* agar layar tidak mati sendiri), mengisi daya, dan tidak menutup aplikasi.
- Pasang ASDrive ke **Layar Utama** (mode aplikasi) supaya lebih stabil.
- Bila kantor butuh pelacakan yang tahan layar terkunci, itu butuh aplikasi asli (Android) atau integrasi alat GPS kendaraan; server menerima titik lokasi lewat API (`POST /bookings/{id}/locations`), sehingga sumber lokasi lain dapat disambungkan dengan penyesuaian.
