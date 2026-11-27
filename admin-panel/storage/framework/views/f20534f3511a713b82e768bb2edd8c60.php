<?php $__env->startSection('title', 'Rincian Peminjaman'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $can = $b['can']; $status = $b['status']['value'];
    $photos = collect($b['photos'] ?? []);
?>

<a href="<?php echo e(route('app.bookings.index')); ?>" class="small d-inline-block mb-2">
    <i class="bi bi-arrow-left"></i> Semua peminjaman
</a>

<?php if(request('baru')): ?>
    <div class="alert alert-success alert-auto">
        <i class="bi bi-check-circle-fill me-1"></i>
        Pengajuan terkirim. Menunggu persetujuan administrator; Anda akan mendapat notifikasi.
    </div>
<?php endif; ?>

<div id="bkError" class="alert alert-danger" hidden role="alert"></div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="ad-card">
            <div class="body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div style="min-width:0">
                        <div class="fs-5 fw-bold"><?php echo e($b['vehicle_name']); ?></div>
                        <span class="text-muted"><?php echo e($b['license_plate']); ?></span>
                    </div>

                    <span class="badge text-bg-<?php echo e($b['status']['color']); ?> fs-6">
                        <?php echo e($b['status']['label']); ?>

                    </span>
                </div>

                <?php if($b['rejection_reason']): ?>
                    <div class="alert alert-danger py-2 mb-2">
                        <b>Ditolak:</b> <?php echo e($b['rejection_reason']); ?>

                    </div>
                <?php endif; ?>

                <?php if($b['cancel_reason']): ?>
                    <div class="alert alert-secondary py-2 mb-2">
                        <b>Alasan pembatalan:</b> <?php echo e($b['cancel_reason']); ?>

                    </div>
                <?php endif; ?>

                <dl class="mb-0">
                    <div class="pt-kv">
                        <dt>Tanggal ambil</dt>
                        <dd><?php echo e(fmt_date($booking->pickup_date)); ?></dd>
                    </div>

                    <?php if($b['picked_up_at']): ?>
                        <div class="pt-kv">
                            <dt>Diambil pada</dt>
                            <dd><?php echo e(\Carbon\Carbon::parse($b['picked_up_at'])->translatedFormat('j M Y, H:i')); ?></dd>
                        </div>
                    <?php endif; ?>

                    <div class="pt-kv">
                        <dt>Berangkat dari</dt>
                        <dd><?php echo e($b['start_location']); ?></dd>
                    </div>

                    <div class="pt-kv">
                        <dt>Tujuan</dt>
                        <dd><?php echo e($b['destination']); ?></dd>
                    </div>

                    <?php if($b['route_distance_km']): ?>
                        <div class="pt-kv">
                            <dt>Jarak rute</dt>
                            <dd>
                                <?php echo e(number_format($b['route_distance_km'], 1, ',', '.')); ?> km sekali jalan
                                <?php if($b['total_distance_km']): ?>
                                    · <?php echo e(number_format($b['total_distance_km'], 1, ',', '.')); ?> km pulang-pergi
                                <?php endif; ?>
                                <?php if($b['route_duration_min']): ?>
                                    · ± <?php echo e($b['route_duration_min']); ?> menit
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>

                    <div class="pt-kv">
                        <dt>Keperluan</dt>
                        <dd><?php echo e($b['purpose']); ?></dd>
                    </div>

                    <?php if($b['contact_phone']): ?>
                        <div class="pt-kv">
                            <dt>Kontak</dt>
                            <dd><?php echo e($b['contact_phone']); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if($b['notes']): ?>
                        <div class="pt-kv">
                            <dt>Catatan</dt>
                            <dd><?php echo e($b['notes']); ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <?php if(($b['destination_changes'] ?? []) !== []): ?>
            <div class="ad-card mt-3">
                <div class="head">
                    <h3>
                        <i class="bi bi-signpost-split me-2"></i>
                        Riwayat Ganti Tujuan
                    </h3>
                </div>

                <div class="body">
                    <ul class="timeline list-unstyled mb-0">
                        <?php $__currentLoopData = $b['destination_changes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <div class="fw-semibold">
                                    <?php echo e($c['previous_destination']); ?> · <?php echo e($c['new_destination']); ?>

                                </div>

                                <div class="small text-muted">
                                    <?php echo e(\Carbon\Carbon::parse($c['at'])->translatedFormat('j M Y, H:i')); ?>

                                    · dari <?php echo e($c['from_place'] ?: 'posisi GPS'); ?>

                                    <?php if($c['reason']): ?>
                                        · Alasan: <?php echo e($c['reason']); ?>

                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if($b['detail_purged']): ?>
            <div class="alert alert-info mt-3 mb-0">
                <i class="bi bi-eraser me-1"></i>
                <b>Foto dan jejak lokasi sudah dihapus</b>
                karena lewat masa simpan. Ringkasan peminjaman tetap tersimpan di kantor.
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-5">
        <?php if($can['checkout'] || $can['checkin'] || $can['change_destination'] || $can['cancel']): ?>
            <div class="ad-card">
                <div class="head">
                    <h3>Tindakan</h3>
                </div>

                <div class="body">
                    <div class="pt-actions">
                        <?php if($can['checkout']): ?>
                            <a class="btn btn-primary btn-pt" href="<?php echo e(route('app.bookings.checkout', $booking)); ?>">
                                <i class="bi bi-key me-1"></i>
                                Ambil Kendaraan (foto odometer)
                            </a>
                        <?php endif; ?>

                        <?php if($can['change_destination']): ?>
                            <a class="btn btn-outline-primary btn-pt" href="<?php echo e(route('app.bookings.destination', $booking)); ?>">
                                <i class="bi bi-signpost-split me-1"></i>
                                Ganti Tujuan
                            </a>
                        <?php endif; ?>

                        <?php if($can['checkin']): ?>
                            <a class="btn btn-primary btn-pt" href="<?php echo e(route('app.bookings.checkin', $booking)); ?>">
                                <i class="bi bi-box-arrow-in-left me-1"></i>
                                Kembalikan Kendaraan
                            </a>
                        <?php endif; ?>

                        <?php if($can['cancel']): ?>
                            <button type="button" class="btn btn-outline-danger btn-pt" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                <i class="bi bi-x-circle me-1"></i>
                                Batalkan Peminjaman
                            </button>
                        <?php endif; ?>
                    </div>

                    <?php if($status === 'approved' && ! $can['checkout']): ?>
                        <p class="pt-note mt-3 mb-0">
                            <i class="bi bi-info-circle"></i>
                            Kendaraan dapat diambil mulai tanggal ambil
                            (<?php echo e(fmt_date($booking->pickup_date)); ?>).
                            Jika tidak diambil sampai tanggal itu lewat, pesanan dibatalkan otomatis.
                        </p>
                    <?php endif; ?>

                    <?php if($status === 'pending'): ?>
                        <p class="pt-note mt-3 mb-0">
                            <i class="bi bi-hourglass-split"></i>
                            Menunggu persetujuan administrator.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if($b['checkout']): ?>
            <div class="ad-card mt-3">
                <div class="head">
                    <h3><i class="bi bi-key me-2"></i>Pengambilan</h3>
                </div>

                <div class="body">
                    <dl class="mb-0">
                        <div class="pt-kv">
                            <dt>Waktu</dt>
                            <dd><?php echo e(\Carbon\Carbon::parse($b['checkout']['picked_up_at'])->translatedFormat('j M Y, H:i')); ?></dd>
                        </div>

                        <div class="pt-kv">
                            <dt>Odometer</dt>
                            <dd>
                                <?php echo e($b['checkout']['odometer_start'] !== null
                                    ? number_format($b['checkout']['odometer_start'], 0, ',', '.') . ' km'
                                    : 'Dibaca administrator dari foto'); ?>

                            </dd>
                        </div>
                    </dl>

                    <?php $__currentLoopData = $photos->where('type', 'odometer_start'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('app.photos.show', $p['id'])); ?>" target="_blank" rel="noopener">
                            <img class="img-fluid rounded mt-2"
                                 src="<?php echo e(route('app.photos.show', $p['id'])); ?>"
                                 alt="Foto odometer pengambilan"
                                 loading="lazy">
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if($b['checkin']): ?>
            <div class="ad-card mt-3">
                <div class="head">
                    <h3><i class="bi bi-box-arrow-in-left me-2"></i>Pengembalian</h3>
                </div>

                <div class="body">
                    <dl class="mb-0">
                        <div class="pt-kv">
                            <dt>Waktu</dt>
                            <dd><?php echo e(\Carbon\Carbon::parse($b['checkin']['returned_at'])->translatedFormat('j M Y, H:i')); ?></dd>
                        </div>

                        <div class="pt-kv">
                            <dt>Odometer</dt>
                            <dd>
                                <?php echo e($b['checkin']['odometer_end'] !== null
                                    ? number_format($b['checkin']['odometer_end'], 0, ',', '.') . ' km'
                                    : 'Dibaca administrator dari foto'); ?>

                            </dd>
                        </div>

                        <div class="pt-kv">
                            <dt>QR pos satpam</dt>
                            <dd>
                                <?php if($b['checkin']['qr_verified']): ?>
                                    <span class="text-success">
                                        <i class="bi bi-qr-code-scan me-1"></i>
                                        Terpindai
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Tidak ada</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <?php $__currentLoopData = $photos->where('type', 'odometer_end'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('app.photos.show', $p['id'])); ?>" target="_blank" rel="noopener">
                            <img class="img-fluid rounded mt-2"
                                 src="<?php echo e(route('app.photos.show', $p['id'])); ?>"
                                 alt="Foto odometer pengembalian"
                                 loading="lazy">
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(! empty($b['history'])): ?>
            <div class="ad-card mt-3">
                <div class="head">
                    <h3>Riwayat Status</h3>
                </div>

                <div class="body">
                    <ul class="timeline list-unstyled mb-0">
                        <?php $__currentLoopData = array_reverse($b['history']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <div class="fw-semibold"><?php echo e($h['to']); ?></div>
                                <div class="small text-muted">
                                    <?php echo e(\Carbon\Carbon::parse($h['at'])->translatedFormat('j M Y, H:i')); ?>

                                    <?php if($h['note']): ?>
                                        · <?php echo e($h['note']); ?>

                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if($can['cancel']): ?>
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Batalkan Peminjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p>Kendaraan akan tersedia kembali untuk orang lain.</p>
                    <label class="form-label" for="cancelReason">Alasan (opsional)</label>
                    <textarea id="cancelReason" class="form-control" rows="3" maxlength="500"></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Kembali
                    </button>
                    <button type="button" class="btn btn-danger" id="cancelGo">
                        Batalkan Peminjaman
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php $__env->startPush('scripts'); ?>
        <script>
            document.getElementById('cancelGo').addEventListener('click', function () {
                var btn = this;
                var err = document.getElementById('bkError');

                PT.busy(btn, true, 'Membatalkan…');

                PT.api('POST', '/bookings/<?php echo e($booking->id); ?>/cancel', {
                    json: {
                        reason: document.getElementById('cancelReason').value.trim() || null
                    }
                }).then(function (r) {
                    if (r.ok) {
                        location.href = <?php echo json_encode(route('app.bookings.index', [], false)) ?>;
                        return;
                    }

                    PT.busy(btn, false);
                    bootstrap.Modal.getInstance(document.getElementById('cancelModal')).hide();
                    PT.showError(err, PT.errorText(r));
                });
            });
        </script>
    <?php $__env->stopPush(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/booking.blade.php ENDPATH**/ ?>