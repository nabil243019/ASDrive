@extends('layouts.admin')
    @section('title', 'Buat Peminjaman')

    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        .admin-map-container {
            height: 260px;
            width: 100%;
            border-radius: 0.375rem;
            z-index: 1;
        }
        .admin-results-box {
            position: absolute;
            z-index: 1050;
            width: 100%;
            max-height: 200px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .admin-results-box .list-group-item {
            cursor: pointer;
            color: #212529;
        }
        .admin-results-box .list-group-item:hover {
            background-color: #f8f9fa;
        }
    </style>
    @endpush

    @section('content')
    <div class="page-head">
        <div>
            <h2>Buat Peminjaman Kendaraan</h2>
            <p>Membuat pesanan atas nama pengguna. Karyawan biasanya mengajukan sendiri lewat aplikasi Android ASDrive. Cukup pilih tanggal ambil; kendaraan dianggap terpakai sampai dikembalikan.</p>
        </div>
    </div>

    <form id="booking-form" method="POST" action="{{ route('admin.bookings.store') }}" novalidate>
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="ad-card mb-3">
                    <div class="head"><h3><i class="bi bi-person me-2"></i>Peminjam &amp; Kendaraan</h3></div>
                    <div class="body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="user_id">Peminjam <span class="text-danger">*</span></label>
                                <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                                    <option value="">— Pilih peminjam —</option>
                                    @foreach($technicians as $t)<option value="{{ $t->id }}" @selected((string) old('user_id') === (string) $t->id)>{{ $t->name }}{{ $t->employee_id ? ' ('.$t->employee_id.')' : '' }}</option>@endforeach
                                </select>
                                @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_phone">Nomor Kontak</label>
                                <input id="contact_phone" name="contact_phone" class="form-control" value="{{ old('contact_phone') }}" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="vehicle_id">Pilih Kendaraan <span class="text-danger">*</span></label>
                                <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" required>
                                    <option value="">— Pilih kendaraan terdaftar —</option>
                                    @foreach($overview as $v)
                                        <option value="{{ $v['id'] }}" @selected((string) old('vehicle_id') === (string) $v['id']) @disabled(! $v['is_available'])
                                                data-name="{{ $v['name'] ?? '' }}" data-plate="{{ $v['license_plate'] ?? '' }}"
                                                data-available="{{ $v['is_available'] ? '1' : '0' }}" data-note="{{ $v['unavailable_note'] ?? '' }}">
                                            {{ $v['is_available'] ? '🟢' : '🔴' }} {{ $v['brand'] ?? '' }} {{ $v['model'] ?? '' }} — {{ $v['license_plate'] ?? '' }}{{ $v['is_available'] ? '' : ' (tidak tersedia)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Hijau = tersedia, merah = tidak tersedia (sedang dipakai/dipesan; keterangannya tampil di bawah setelah dipilih). Kendaraan yang belum ada harus didaftarkan lebih dulu di menu <a href="{{ route('admin.vehicles.create') }}">Kendaraan</a>.</div>
                            </div>
                            <div class="col-12"><div id="vehicle-detail" class="border rounded-3 p-3 bg-light d-none"></div></div>
                        </div>
                    </div>
                </div>

                <div class="ad-card mb-3">
                    <div class="head"><h3><i class="bi bi-calendar-event me-2"></i>Tanggal Ambil</h3></div>
                    <div class="body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="pickup_date">Pilih Tanggal Pengambilan <span class="text-danger">*</span></label>
                                <input type="text" id="pickup_date" name="pickup_date" value="{{ old('pickup_date', now()->toDateString()) }}" class="form-control js-date @error('pickup_date') is-invalid @enderror" data-min="today" @if($maxAdvanceDays > 0) data-max-days="{{ $maxAdvanceDays }}" @endif placeholder="Pilih tanggal pengambilan" required>
                                @error('pickup_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">Tanpa jam dan tanpa tanggal pengembalian. Kendaraan dianggap terpakai sampai peminjam mengembalikannya dan memindai QR di pos satpam.</div>
                            </div>
                            <div class="col-12">
                                <div id="availability-box" class="avail-box info"><i class="bi bi-info-circle"></i><span>Pilih kendaraan dan tanggal ambil.</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ad-card">
                    <div class="head"><h3><i class="bi bi-signpost-2 me-2"></i>Informasi Perjalanan</h3></div>
                    <div class="body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Lokasi Awal</label>
                                <div class="form-control bg-body-secondary" style="height:auto" aria-readonly="true"><i class="bi bi-building me-1"></i><b id="office-name">{{ $office['name'] }}</b><div class="small text-muted">{{ $office['address'] }}</div></div>
                                <div class="form-text">Titik awal tetap di kantor. Dapat diubah di Pengaturan Aplikasi → Lokasi Kantor.</div>
                            </div>
                            <div class="col-12 position-relative">
                                <label class="form-label" for="admin-q">Cari Tujuan <span class="text-danger">*</span></label>
                                
                                @if($frequent->isNotEmpty())
                                <div class="small fw-semibold text-muted mb-2">Tujuan yang sering didatangi</div>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach($frequent as $f)
                                    <button type="button" class="btn btn-sm btn-outline-secondary frequent-chip" data-name="{{ $f->name }}" data-lat="{{ $f->lat }}" data-lng="{{ $f->lng }}">
                                        <i class="bi bi-clock-history me-1"></i>{{ Str::before($f->name, ',') }}
                                    </button>
                                    @endforeach
                                </div>
                                @endif

                                <div class="input-group mb-2">
                                    <input id="admin-q" type="search" class="form-control @error('destination') is-invalid @enderror" placeholder="Cari nama tempat atau alamat (min. 3 huruf)..." autocomplete="off" value="{{ old('destination') }}">
                                    <button type="button" id="admin-search-btn" class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Cari</button>
                                </div>
                                <div id="admin-results" class="admin-results-box list-group mb-2" hidden></div>
                                
                                <!-- Kontainer Peta yang Dipastikan Tampil -->
                                <div id="admin-map" class="admin-map-container border mb-2"></div>
                                <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i>Ketuk peta atau pilih hasil pencarian untuk menentukan titik tujuan.</div>
                                
                                <input type="hidden" name="destination" id="destination" value="{{ old('destination') }}">
                                <input type="hidden" name="dest_lat" id="dest_lat" value="{{ old('dest_lat') }}">
                                <input type="hidden" name="dest_lng" id="dest_lng" value="{{ old('dest_lng') }}">
                                @error('destination')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="purpose">Keperluan <span class="text-danger">*</span></label>
                                <input id="purpose" name="purpose" class="form-control @error('purpose') is-invalid @enderror" value="{{ old('purpose') }}" required>
                                @error('purpose')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="notes">Catatan Tambahan</label>
                                <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Nama peminjam, Contoh: Rendy">{{ old('notes') }}</textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="auto_approve" id="auto_approve" value="1" @checked(old('auto_approve'))>
                                    <label class="form-check-label" for="auto_approve">Langsung setujui pesanan ini</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="ad-card mb-3" style="position:sticky;top:84px">
                    <div class="head"><h3><i class="bi bi-card-checklist me-2"></i>Ringkasan Peminjaman</h3></div>
                    <div class="body">
                        <div id="booking-summary"></div>
                        <button id="submit-btn" type="submit" class="btn btn-primary w-100 mt-3" disabled><i class="bi bi-send me-1"></i>Ajukan Peminjaman</button>
                        <div class="form-text mt-2">Server tetap memeriksa ketersediaan kendaraan saat menyimpan.</div>
                    </div>
                </div>
            </div>
        </div>
    </form>
    @endsection

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/booking-form.js') }}"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var officeLat = {{ $office['lat'] ?? -6.5976 }};
        var officeLng = {{ $office['lng'] ?? 106.7996 }};

        var map = L.map('admin-map').setView([officeLat, officeLng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        var marker = null;
        var inputQ = document.getElementById('admin-q');
        var btnSearch = document.getElementById('admin-search-btn');
        var resultsBox = document.getElementById('admin-results');
        var hiddenDest = document.getElementById('destination');
        var hiddenLat = document.getElementById('dest_lat');
        var hiddenLng = document.getElementById('dest_lng');

        function setLocation(lat, lng, name) {
            hiddenDest.value = name;
            hiddenLat.value = lat;
            hiddenLng.value = lng;
            inputQ.value = name;

            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function(e) {
                    var pos = marker.getLatLng();
                    reverseGeocode(pos.lat, pos.lng);
                });
            }
            map.setView([lat, lng], 16);
            resultsBox.hidden = true;
        }

        function showMsg(text, isError) {
            resultsBox.innerHTML = '';
            var m = document.createElement('div');
            m.className = 'list-group-item small ' + (isError ? 'text-danger' : 'text-muted');
            m.textContent = text;
            resultsBox.appendChild(m);
            resultsBox.hidden = false;
        }

        function getJson(url) {
            return fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (body) { return { ok: r.ok, body: body }; });
                });
        }

        function searchPlaces(query) {
            if (!query || query.length < 3) { showMsg('Ketik minimal 3 huruf.', false); return; }
            showMsg('Mencari...', false);

            getJson('/geo/search?q=' + encodeURIComponent(query) + '&lat=' + officeLat + '&lng=' + officeLng)
                .then(function (r) {
                    if (!r.ok) { showMsg((r.body && r.body.message) ? r.body.message : 'Gagal memuat hasil pencarian.', true); return; }
                    var data = Array.isArray(r.body.data) ? r.body.data : [];
                    if (data.length === 0) { showMsg('Lokasi tidak ditemukan.', false); return; }
                    resultsBox.innerHTML = '';
                    data.forEach(function (item) {
                        var div = document.createElement('div');
                        div.className = 'list-group-item list-group-item-action small';
                        var t = document.createElement('div'); t.className = 'fw-semibold'; t.textContent = item.name || '';
                        var a = document.createElement('div'); a.className = 'text-muted'; a.textContent = item.address || '';
                        div.appendChild(t); div.appendChild(a);
                        div.addEventListener('click', function () {
                            setLocation(parseFloat(item.lat), parseFloat(item.lng), item.name || item.address);
                        });
                        resultsBox.appendChild(div);
                    });
                    resultsBox.hidden = false;
                })
                .catch(function () { showMsg('Gagal memuat hasil pencarian.', true); });
        }

        function reverseGeocode(lat, lng) {
            function fallback() {
                var n = lat.toFixed(5) + ', ' + lng.toFixed(5);
                hiddenDest.value = n; hiddenLat.value = lat; hiddenLng.value = lng; inputQ.value = n;
            }
            getJson('/geo/reverse?lat=' + lat + '&lng=' + lng)
                .then(function (r) {
                    if (!r.ok || !r.body) { fallback(); return; }
                    var name = r.body.name || r.body.address;
                    if (!name) { fallback(); return; }
                    hiddenDest.value = name; hiddenLat.value = lat; hiddenLng.value = lng; inputQ.value = name;
                })
                .catch(fallback);
        }

        btnSearch.addEventListener('click', function() {
            searchPlaces(inputQ.value);
        });

        inputQ.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchPlaces(inputQ.value);
            }
        });

        map.on('click', function(e) {
            setLocation(e.latlng.lat, e.latlng.lng, e.latlng.lat.toFixed(5) + ', ' + e.latlng.lng.toFixed(5));
            reverseGeocode(e.latlng.lat, e.latlng.lng);
        });

        document.querySelectorAll('.frequent-chip').forEach(function(btn) {
            btn.addEventListener('click', function() {
                setLocation(parseFloat(this.dataset.lat), parseFloat(this.dataset.lng), this.dataset.name);
            });
        });

        if (hiddenLat.value && hiddenLng.value) {
            setLocation(parseFloat(hiddenLat.value), parseFloat(hiddenLng.value), hiddenDest.value);
        }
    });
    </script>
    @endpush