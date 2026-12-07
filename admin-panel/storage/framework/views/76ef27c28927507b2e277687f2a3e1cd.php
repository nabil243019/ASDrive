<?php $__env->startSection('title', 'Pinjam Kendaraan'); ?>
<?php $__env->startPush('styles'); ?><link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet"><?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<h2 class="pt-page-title d-lg-none">Pinjam Kendaraan</h2>
<p class="pt-page-sub">Pilih kendaraan dan tanggal pengambilan, kendaraan akan dianggap dipakai hingga anda mengembalikannya kembali ke kantor.</p>

<div id="bkError" class="alert alert-danger" hidden role="alert"></div>

<form id="bkForm" novalidate>
<div class="row g-3">
    
    <div class="col-12 col-xl-7">
        
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-car-front me-2"></i>1. Pilih Kendaraan</h3></div>
            <div class="body">
                <div class="pt-legend mb-3">
                    <span style="--c:var(--pt-ok)">Tersedia (bisa dipilih)</span>
                    <span style="--c:var(--pt-bad)">Tidak tersedia</span>
                    <span style="--c:var(--pt-maint)">Perawatan</span>
                </div>
                <div class="row g-2" role="radiogroup" aria-label="Kendaraan">
                    <?php $__empty_1 = true; $__currentLoopData = $overview; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="col-12 col-md-6">
                            <label class="pt-pick d-block h-100 <?php echo e($v['is_available'] ? '' : 'disabled'); ?>">
                                <input type="radio" name="vehicle_id" value="<?php echo e($v['id']); ?>" <?php if(! $v['is_available']): echo 'disabled'; endif; ?> <?php if($preselect === $v['id'] && $v['is_available']): echo 'checked'; endif; ?>>
                                <?php echo $__env->make('portal._vehicle_card', ['v' => $v, 'link' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </label>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="col-12 text-muted">Administrator belum menambahkan kendaraan.</div>
                    <?php endif; ?>
                </div>
                <div class="invalid-feedback d-block" id="vehErr"></div>
            </div>
        </div>

        
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-calendar-event me-2"></i>2. Tanggal Ambil</h3></div>
            <div class="body">
                <label class="form-label" for="pickup_date">Tanggal pengambilan <span class="text-danger">*</span></label>
                <input type="text" id="pickup_date" name="pickup_date" value="<?php echo e(now()->toDateString()); ?>" class="form-control js-date" data-min="today" <?php if($maxAdvanceDays > 0): ?> data-max-days="<?php echo e($maxAdvanceDays); ?>" <?php endif; ?> placeholder="Pilih tanggal" required>
                <div class="invalid-feedback">Kolom ini wajib diisi</div>
                <div class="form-text">Hanya tanggal, tanpa jam.<?php if($maxAdvanceDays > 0): ?> Maksimal <?php echo e($maxAdvanceDays); ?> hari ke depan.<?php endif; ?></div>
            </div>
        </div>

        
        <div class="ad-card mb-3 mb-xl-0">
            <div class="head"><h3><i class="bi bi-card-text me-2"></i>4. Keperluan</h3></div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="purpose">Keperluan <span class="text-danger">*</span></label>
                    <input id="purpose" name="purpose" class="form-control" maxlength="255" placeholder="Contoh: Instalasi jaringan di klien" required>
                    <div class="invalid-feedback">Kolom ini wajib diisi</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact_phone">Nomor yang bisa dihubungi</label>
                    <input id="contact_phone" name="contact_phone" class="form-control" maxlength="30" inputmode="tel" value="<?php echo e($user->phone); ?>" placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label class="form-label" for="notes">Catatan</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="1000" class="form-control" placeholder="Opsional"></textarea>
                </div>
            </div>
        </div>
    </div>

    
    <div class="col-12 col-xl-5">
        
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-geo-alt me-2"></i>3. Tujuan</h3></div>
            <div class="body">
                <div class="mb-3 small"><b>Titik awal:</b> <i class="bi bi-building"></i> <?php echo e($office['name']); ?> <span class="text-muted">(tetap, diatur admin)</span></div>
                <?php echo $__env->make('portal._place_picker', ['pid' => 'pp', 'office' => $office, 'frequent' => $frequent], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

        
        <div class="ad-card mb-3">
            <div class="head"><h3>Ringkasan</h3></div>
            <div class="body" id="bkSummary"></div>
        </div>

        
        <div class="pt-sticky">
            <button id="bkSubmit" type="submit" class="btn btn-primary btn-pt w-100 py-2 fs-6">
                <i class="bi bi-send me-1"></i>Ajukan Peminjaman
            </button>
        </div>
    </div>
</div>
</form>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?php echo e(asset('js/portal-place.js')); ?>?v=<?php echo e(filemtime(public_path('js/portal-place.js'))); ?>"></script>
<script>
(function () {
  var form = document.getElementById('bkForm'), submit = document.getElementById('bkSubmit'), err = document.getElementById('bkError');
  var overview = <?php echo json_encode(collect($overview)->keyBy('id'), 15, 512) ?>;
  var pick = PT.place(document.getElementById('pp'), { routeLabel: 'dihitung pulang-pergi oleh server', onChange: refresh });
  var presetDest = new URLSearchParams(location.search).get('tujuan');
  if (presetDest) pick.chooseFrequent(presetDest);

  function vehicle() { var r = form.querySelector('[name=vehicle_id]:checked'); return r ? overview[r.value] : null; }
  
  function refresh() {
    var v = vehicle(), p = pick.place, d = form.pickup_date.value;
    var rows = [
      ['Kendaraan', v ? v.brand + ' ' + v.model + ' — ' + v.license_plate : '—'], 
      ['Tanggal ambil', d || '—'], 
      ['Tujuan', p ? (p.name || '') : '—'], 
      ['Jarak', pick.route ? '±' + pick.route.distance_km.toFixed(1) + ' km sekali jalan' : '—']
    ];
    document.getElementById('bkSummary').innerHTML = rows.map(function (r) { 
      return '<div class="d-flex justify-content-between gap-3 py-1 border-bottom small"><span class="text-muted">' + r[0] + '</span><b class="text-end">' + PT.esc(r[1]) + '</b></div>'; 
    }).join('');
  }

  form.addEventListener('input', refresh); 
  form.addEventListener('change', refresh);
  refresh();

  form.addEventListener('submit', function (e) {
    e.preventDefault(); 
    PT.showError(err, '');
    
    var v = vehicle(), p = pick.place;
    var isValid = true;
    var firstInvalidEl = null;

    document.getElementById('vehErr').textContent = '';
    form.pickup_date.classList.remove('is-invalid');
    form.purpose.classList.remove('is-invalid');

    if (!v) {
      isValid = false;
      document.getElementById('vehErr').textContent = 'Kolom ini wajib diisi. Silakan pilih salah satu kendaraan.';
      if (!firstInvalidEl) firstInvalidEl = document.querySelector('[role="radiogroup"]');
    }

    if (!form.pickup_date.value.trim()) {
      isValid = false;
      form.pickup_date.classList.add('is-invalid');
      if (!firstInvalidEl) firstInvalidEl = form.pickup_date;
    }

    if (!form.purpose.value.trim()) {
      isValid = false;
      form.purpose.classList.add('is-invalid');
      if (!firstInvalidEl) firstInvalidEl = form.purpose;
    }

    if (!p) {
      isValid = false;
      PT.showError(err, 'Silakan pilih lokasi tujuan pada peta / pencarian.');
      if (!firstInvalidEl) firstInvalidEl = document.getElementById('pp');
    }

    if (!isValid) {
      if (firstInvalidEl) {
        firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof firstInvalidEl.focus === 'function') firstInvalidEl.focus();
      }
      return;
    }

    PT.busy(submit, true, 'Mengajukan…');
    PT.api('POST', '/bookings', { json: {
      vehicle_id: v.id, 
      pickup_date: form.pickup_date.value, 
      destination: (p.address || p.name), 
      dest_lat: p.lat, 
      dest_lng: p.lng, 
      round_trip: true,
      purpose: form.purpose.value.trim(), 
      notes: form.notes.value.trim() || null, 
      contact_phone: form.contact_phone.value.trim() || null,
    } }).then(function (r) {
      if (r.ok && r.data.data) { 
        location.href = '/app/peminjaman/' + r.data.data.id + '?baru=1'; 
        return; 
      }
      PT.busy(submit, false); 
      PT.showError(err, PT.errorText(r));
      if (r.status === 409) PT.showError(err, PT.errorText(r) + ' Muat ulang halaman ini untuk melihat kendaraan yang tersedia.');
    });
  });
})();
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/book.blade.php ENDPATH**/ ?>