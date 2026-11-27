# ERD Database ASDrive

Dokumen serah terima: diagram relasi antar tabel database ASDrive (27 tabel, 42 relasi).

## Isi folder

| Berkas | Fungsi |
|---|---|
| `ERD_ASDrive.html` | Halaman utama: diagram bertab, kamus data, daftar relasi. Buka langsung di peramban. |
| `erd_peta_utama.svg` | Gambaran besar: tabel inti dan satelitnya. |
| `erd_pengguna.svg`, `erd_peminjaman.svg`, `erd_inspeksi.svg`, `erd_armada.svg` (kendaraan & pelacakan perjalanan), `erd_notifikasi.svg`, `erd_sistem.svg` | Diagram per kelompok tabel, lengkap dengan kolom. |
| `schema.json` | Salinan struktur database (tabel, kolom, kunci asing, unik) yang dipakai pembuat diagram. |
| `meta.py` | Keterangan Bahasa Indonesia tiap tabel, kelompok, dan catatan kolom. |
| `generate_erd.py`, `build_html.py`, `template.html` | Pembuat diagram dan halaman. |

## Cara membaca diagram

- **PK** kunci utama, **FK** kunci asing, **UQ** nilai unik. Tipe abu-abu dengan `?` = boleh kosong.
- Garis menghubungkan kolom FK (anak) ke kunci utama tabel induk.
- Ujung kaki ayam = banyak; dua garis = tepat satu; lingkaran = boleh kosong.
- Garis putus-putus = hubungan logis tanpa kunci asing di database.
- Warna header = kelompok tabel. Abu-abu pada tabel kecil = tabel dari kelompok lain.

## Memperbarui diagram setelah struktur database berubah

1. Jalankan migrasi pada database pengembangan (`php artisan migrate`).
2. Ekspor ulang struktur ke `schema.json` (format: per tabel `columns`, `fks`, `uniques`; ambil dari `information_schema` MySQL/MariaDB setelah `php artisan migrate:fresh`).
3. Bila ada tabel baru, tambahkan keterangannya di `meta.py` (`DOMAINS` dan `TABLES`) dan tempatkan di `LAYOUTS` pada `generate_erd.py`.
4. Jalankan:

```bash
cd docs/erd
python3 generate_erd.py
python3 build_html.py
```

Pembuat diagram memerlukan Python 3 saja (tanpa pustaka tambahan). Relasi hanya boleh antar kolom yang bersebelahan di `LAYOUTS`; bila tidak, skrip berhenti dengan pesan yang menyebut tabelnya.

## Catatan penting

- Kolom lama pada `users` (`employee_id`, `approval_status`, `registered_via`, `approved_by`, `approved_at`, `rejection_reason`, `whatsapp_number`, `whatsapp_opt_in_at`) sisa fitur yang sudah dihapus.
- Tabel alat GPS lama (`gps_devices`, `gps_latest_positions`, `gps_position_histories`, `geofences`, `gps_alerts`, `gps_alert_events`) sudah dihapus; pelacakan memakai lokasi ponsel (`trip_tracks`, `trip_locations`, `trip_alerts`, `trip_alert_events`).
- Tanpa kunci asing: `personal_access_tokens` dan `audit_logs` (polimorfik), `password_reset_tokens` (email), `users.approved_by`.
- Status kendaraan "sedang dipakai" dihitung dari peminjaman, tidak disimpan di `vehicles`.
- Peminjaman hanya punya `pickup_date` (tanggal ambil). Tabel `booking_extensions` (tambah waktu) dihapus; ditambah `booking_destination_changes` (ganti tujuan) dan `frequent_destinations` (tujuan yang sering dipakai).
- Ubah struktur database hanya lewat migrasi Laravel.
