<?php $__env->startSection('title', 'Detail Peminjaman #'.$booking->id); ?>
<?php $__env->startPush('styles'); ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><?php $__env->stopPush(); ?>

<?php
    $st = $booking->status->value;
    $canDecide = $st === 'pending';
    $canCancel = in_array($st, ['pending', 'approved'], true);
    $canReschedule = in_array($st, ['pending', 'approved'], true);
    $co = $booking->checkout;
    $ci = $booking->checkin;
    $photosOf = fn ($types) => $booking->photos->filter(fn ($p) => in_array($p->type->value, $types, true));
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Peminjaman #<?php echo e($booking->id); ?> <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $booking->status,'class' => 'ms-2 fs-6 align-middle']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($booking->status),'class' => 'ms-2 fs-6 align-middle']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?></h2>
        <p>Diajukan <?php echo e(fmt_dt($booking->created_at)); ?> oleh <?php echo e($booking->user?->name); ?></p>
    </div>
    <a href="<?php echo e(route('admin.bookings.index')); ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-info-circle me-2"></i>Informasi Peminjaman</h3></div>
            <div class="body">
                <dl class="row mb-0 detail-list">
                    <dt class="col-sm-4">Peminjam</dt><dd class="col-sm-8"><?php echo e($booking->user?->name); ?> <?php if($booking->user?->employee_id): ?><span class="text-muted">(<?php echo e($booking->user->employee_id); ?>)</span><?php endif; ?></dd>
                    <dt class="col-sm-4">Kontak</dt><dd class="col-sm-8"><?php echo e($booking->contact_phone ?: ($booking->user?->phone ?: '-')); ?></dd>
                    <dt class="col-sm-4">Kendaraan</dt><dd class="col-sm-8"><?php echo e($booking->vehicle_name_snapshot); ?> <span class="plate ms-1"><?php echo e($booking->plate_snapshot); ?></span></dd>
                    <dt class="col-sm-4">Tanggal Ambil</dt><dd class="col-sm-8"><?php echo e($booking->pickup_date->translatedFormat('l, j F Y')); ?></dd>
                    <dt class="col-sm-4">Pengembalian</dt><dd class="col-sm-8">
                        <?php if($ci): ?>Dikembalikan <?php echo e(fmt_dt($ci->returned_at)); ?>

                        <?php elseif($st === 'in_use'): ?><span class="badge text-bg-warning">Belum dikembalikan</span> <span class="text-muted small">sejak <?php echo e(fmt_dt($co?->picked_up_at)); ?></span>
                        <?php else: ?><span class="text-muted">Tidak ada tanggal kembali; peminjaman berakhir saat kendaraan dikembalikan (scan QR).</span><?php endif; ?>
                    </dd>
                    <dt class="col-sm-4">Lokasi Awal</dt><dd class="col-sm-8"><?php echo e($booking->start_location); ?><?php if($booking->start_lat !== null): ?><div class="small text-muted font-monospace"><?php echo e($booking->start_lat); ?>, <?php echo e($booking->start_lng); ?></div><?php endif; ?></dd>
                    <dt class="col-sm-4">Tujuan<?php echo e($booking->destinationChanges->isNotEmpty() ? ' Saat Ini' : ''); ?></dt><dd class="col-sm-8"><?php echo e($booking->destination); ?><?php if($booking->dest_lat !== null): ?><div class="small text-muted font-monospace"><?php echo e($booking->dest_lat); ?>, <?php echo e($booking->dest_lng); ?></div><?php endif; ?></dd>
                    <?php if($booking->route_distance_km !== null): ?>
                        <dt class="col-sm-4">Jarak Rute</dt><dd class="col-sm-8"><span class="fw-semibold"><?php echo e(number_format($booking->route_distance_km, 1, ',', '.')); ?> km</span> sekali jalan
                            <?php if($booking->round_trip): ?> · <span class="fw-semibold"><?php echo e(number_format($booking->total_distance_km, 1, ',', '.')); ?> km</span> pulang-pergi <?php endif; ?>
                            <span class="text-muted small">(± <?php echo e(fmt_duration((int) $booking->route_duration_min)); ?> berkendara, perkiraan dari penyedia peta)</span></dd>
                    <?php endif; ?>
                    <dt class="col-sm-4">Keperluan</dt><dd class="col-sm-8"><?php echo e($booking->purpose); ?></dd>
                    <dt class="col-sm-4">Rute Rencana</dt><dd class="col-sm-8">
                        <?php if($booking->plannedRoute): ?><span class="text-success">Ada (<?php echo e($booking->plannedRoute->points()->count()); ?> titik)</span><?php else: ?><span class="text-muted">Belum ada (penyimpangan rute tidak dipantau)</span><?php endif; ?>
                        <?php if (! (in_array($st, ['completed', 'cancelled', 'rejected'], true))): ?><a href="<?php echo e(route('admin.routes.edit', $booking)); ?>" class="ms-2 small">Atur rute</a><?php endif; ?>
                    </dd>
                    <dt class="col-sm-4">Catatan</dt><dd class="col-sm-8"><?php echo e($booking->notes ?: '-'); ?></dd>
                    <?php if($booking->approver): ?>
                        <dt class="col-sm-4">Keputusan Oleh</dt><dd class="col-sm-8"><?php echo e($booking->approver->name); ?> · <?php echo e(fmt_dt($booking->decided_at)); ?></dd>
                    <?php endif; ?>
                    <?php if($booking->rejection_reason): ?>
                        <dt class="col-sm-4">Alasan Penolakan</dt><dd class="col-sm-8 text-danger"><?php echo e($booking->rejection_reason); ?></dd>
                    <?php endif; ?>
                    <?php if($booking->cancel_reason || $booking->cancelled_at): ?>
                        <dt class="col-sm-4">Pembatalan</dt><dd class="col-sm-8"><?php echo e(fmt_dt($booking->cancelled_at)); ?> — <?php echo e($booking->cancel_reason ?: 'Tanpa alasan'); ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <?php if($booking->destinationChanges->isNotEmpty()): ?>
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-signpost-2 me-2"></i>Riwayat Ganti Tujuan</h3><span class="badge text-bg-info"><?php echo e($booking->destinationChanges->count()); ?>x diganti</span></div>
            <div class="body">
                <?php $__currentLoopData = $booking->destinationChanges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="border rounded p-2 mb-2">
                        <div class="small text-muted"><?php echo e(fmt_dt($c->created_at)); ?></div>
                        <div><b><?php echo e($c->previous_destination); ?></b> <i class="bi bi-arrow-right mx-1"></i> <b><?php echo e($c->new_destination); ?></b></div>
                        <div class="small text-muted">Titik awal (GPS peminjam): <?php echo e($c->from_place ?: 'Posisi GPS'); ?><?php if($c->from_lat !== null): ?> <span class="font-monospace">(<?php echo e($c->from_lat); ?>, <?php echo e($c->from_lng); ?>)</span><?php endif; ?>
                            <?php if($c->route_distance_km !== null): ?> · ± <?php echo e(number_format($c->route_distance_km, 1, ',', '.')); ?> km ke tujuan baru <?php endif; ?></div>
                        <div class="small">Alasan: <?php echo e($c->reason ?: '—'); ?></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($booking->start_lat !== null && $booking->dest_lat !== null): ?>
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-signpost-split me-2"></i>Peta Rute Rencana</h3></div>
            <div class="body">
                <div id="routeMap" style="height: 320px; border-radius: 12px;"></div>
                <?php if($booking->route_polyline === null): ?><div class="small text-muted mt-2">Garis rute tidak tersedia (layanan rute tidak terjangkau saat pesanan dibuat); hanya titik awal dan tujuan yang ditampilkan.</div><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($booking->is_detail_purged): ?>
            <div class="alert alert-secondary d-flex align-items-start gap-2">
                <i class="bi bi-archive fs-5"></i>
                <div><b>Detail lama sudah dihapus.</b> Sesuai aturan retensi (<?php echo e(\App\Support\Settings::int('retention.detail_days')); ?> hari), foto odometer dan jejak lokasi peminjaman ini dihapus pada <?php echo e(fmt_dt($booking->detail_purged_at)); ?>. Ringkasan (peminjam, kendaraan, tanggal, tujuan, odometer, verifikasi QR) tetap tersimpan.</div>
            </div>
        <?php endif; ?>

        
        <div class="ad-card mb-3">
            <div class="head">
                <h3><i class="bi bi-box-arrow-up-right me-2"></i>Bukti Pengambilan Kendaraan</h3>
                <?php if($co): ?>
                    <?php if($co->verified_at): ?><span class="badge text-bg-success"><i class="bi bi-patch-check me-1"></i>Terverifikasi</span>
                    <?php else: ?><span class="badge text-bg-warning">Belum diverifikasi</span><?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="body">
                <?php if(! $co): ?>
                    <?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['icon' => 'clipboard-x','text' => 'Kendaraan belum diambil. Peminjam mengambil kendaraan di aplikasi pada atau sesudah tanggal ambil, dengan foto odometer.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'clipboard-x','text' => 'Kendaraan belum diambil. Peminjam mengambil kendaraan di aplikasi pada atau sesudah tanggal ambil, dengan foto odometer.']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $attributes = $__attributesOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__attributesOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $component = $__componentOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__componentOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
                <?php else: ?>
                    <dl class="row detail-list">
                        <dt class="col-sm-4">Waktu Pengambilan</dt><dd class="col-sm-8"><?php echo e(fmt_dt($co->picked_up_at)); ?> oleh <?php echo e($co->performer?->name); ?></dd>
                        <dt class="col-sm-4">Odometer Awal</dt><dd class="col-sm-8 fw-semibold"><?php echo e($co->odometer_start !== null ? fmt_km($co->odometer_start) : 'Belum diisi — baca dari foto, lalu isi lewat Koreksi Odometer'); ?></dd>
                        <?php if($co->correction_note): ?><dt class="col-sm-4">Koreksi Odometer</dt><dd class="col-sm-8 text-warning-emphasis"><?php echo e($co->correction_note); ?></dd><?php endif; ?>
                        <?php if($co->verified_at): ?><dt class="col-sm-4">Diverifikasi</dt><dd class="col-sm-8"><?php echo e($co->verifier?->name); ?> · <?php echo e(fmt_dt($co->verified_at)); ?></dd><?php endif; ?>
                    </dl>
                    <div class="photo-grid">
                        <?php $__currentLoopData = $photosOf(['odometer_start', 'condition_start']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('admin.photos.show', $p)); ?>" target="_blank" rel="noopener">
                                <img src="<?php echo e(route('admin.photos.show', $p)); ?>" alt="<?php echo e($p->type->label()); ?>" loading="lazy"><span><?php echo e($p->type->label()); ?></span>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php if(! $co->verified_at): ?>
                        <form method="POST" action="<?php echo e(route('admin.bookings.verify-checkout', $booking)); ?>" class="mt-3" data-confirm="Verifikasi bukti pengambilan ini?"><?php echo csrf_field(); ?>
                            <button class="btn btn-success btn-sm"><i class="bi bi-patch-check me-1"></i>Verifikasi Pengambilan</button>
                        </form>
                    <?php endif; ?>
                    <?php if($booking->is_detail_purged && $photosOf(['odometer_start', 'condition_start'])->isEmpty()): ?><div class="small text-muted mt-2">Foto sudah dihapus oleh retensi.</div><?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="ad-card mb-3">
            <div class="head">
                <h3><i class="bi bi-box-arrow-in-down-left me-2"></i>Bukti Pengembalian Kendaraan</h3>
                <?php if($ci): ?>
                    <?php if($ci->verified_at): ?><span class="badge text-bg-success"><i class="bi bi-patch-check me-1"></i>Terverifikasi</span>
                    <?php else: ?><span class="badge text-bg-warning">Belum diverifikasi</span><?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="body">
                <?php if(! $ci): ?>
                    <?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['icon' => 'clipboard-x','text' => 'Kendaraan belum dikembalikan. Pengembalian wajib foto odometer dan scan QR di pos satpam.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'clipboard-x','text' => 'Kendaraan belum dikembalikan. Pengembalian wajib foto odometer dan scan QR di pos satpam.']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $attributes = $__attributesOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__attributesOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $component = $__componentOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__componentOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
                <?php else: ?>
                    <dl class="row detail-list">
                        <dt class="col-sm-4">Waktu Pengembalian</dt><dd class="col-sm-8"><?php echo e(fmt_dt($ci->returned_at)); ?> oleh <?php echo e($ci->performer?->name); ?></dd>
                        <dt class="col-sm-4">Odometer Akhir</dt><dd class="col-sm-8 fw-semibold"><?php echo e($ci->odometer_end !== null ? fmt_km($ci->odometer_end) : 'Belum diisi — baca dari foto'); ?></dd>
                        <dt class="col-sm-4">Jarak Tempuh</dt><dd class="col-sm-8 fw-semibold"><?php echo e($ci->distance_km !== null ? fmt_km($ci->distance_km) : '-'); ?></dd>
                        <dt class="col-sm-4">Verifikasi QR Kantor</dt>
                        <dd class="col-sm-8">
                            <?php if($ci->qr_verified_at): ?>
                                <span class="badge text-bg-success"><i class="bi bi-qr-code-scan me-1"></i>QR pos satpam terpindai</span>
                                <span class="small text-muted"><?php echo e(fmt_dt($ci->qr_verified_at)); ?></span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Tidak ada (data sebelum fitur QR)</span>
                            <?php endif; ?>
                        </dd>
                        <?php if($ci->qr_verified_at): ?>
                            <dt class="col-sm-4">Posisi Saat Scan</dt>
                            <dd class="col-sm-8">
                                <?php if($ci->qr_location_ok === true): ?><span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>Di kantor</span> <span class="small text-muted">(± <?php echo e($ci->qr_distance_m); ?> m dari titik kantor)</span>
                                <?php elseif($ci->qr_location_ok === false): ?><span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Di luar radius kantor</span> <span class="small text-muted">(± <?php echo e($ci->qr_distance_m); ?> m dari titik kantor) — periksa bersama peminjam</span>
                                <?php else: ?><span class="text-muted">Lokasi ponsel tidak terkirim / titik kantor belum diatur</span><?php endif; ?>
                            </dd>
                        <?php endif; ?>
                        <?php if($ci->correction_note): ?><dt class="col-sm-4">Koreksi Odometer</dt><dd class="col-sm-8 text-warning-emphasis"><?php echo e($ci->correction_note); ?></dd><?php endif; ?>
                        <?php if($ci->verified_at): ?><dt class="col-sm-4">Diverifikasi</dt><dd class="col-sm-8"><?php echo e($ci->verifier?->name); ?> · <?php echo e(fmt_dt($ci->verified_at)); ?></dd><?php endif; ?>
                    </dl>
                    <div class="photo-grid">
                        <?php $__currentLoopData = $photosOf(['odometer_end', 'condition_end', 'damage']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('admin.photos.show', $p)); ?>" target="_blank" rel="noopener">
                                <img src="<?php echo e(route('admin.photos.show', $p)); ?>" alt="<?php echo e($p->type->label()); ?>" loading="lazy"><span><?php echo e($p->type->label()); ?></span>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php if($booking->is_detail_purged && $photosOf(['odometer_end', 'condition_end', 'damage'])->isEmpty()): ?><div class="small text-muted mt-2">Foto sudah dihapus oleh retensi.</div><?php endif; ?>
                    <?php if(! $ci->verified_at): ?>
                        <form method="POST" action="<?php echo e(route('admin.bookings.verify-checkin', $booking)); ?>" class="mt-3" data-confirm="Verifikasi bukti pengembalian ini?"><?php echo csrf_field(); ?>
                            <button class="btn btn-success btn-sm"><i class="bi bi-patch-check me-1"></i>Verifikasi Pengembalian</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <?php ($trk = $booking->track); ?>
        <?php if($trk): ?>
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Perjalanan</h3></div>
            <div class="body">
                <?php ($d = $trk->display()); ?>
                <div class="d-flex align-items-center gap-2 mb-2"><span class="trk-pill c-<?php echo e($d['color']); ?>"><?php echo e($d['label']); ?></span><?php if($trk->isLive() && $trk->last_speed_kph !== null): ?><span class="small text-muted"><?php echo e((int) round($trk->last_speed_kph)); ?> km/jam</span><?php endif; ?></div>
                <div class="small text-muted mb-3">
                    <?php if($trk->last_seen_at): ?>Lokasi terakhir dari ponsel peminjam: <?php echo e(fmt_dt($trk->last_seen_at)); ?>.<?php else: ?> Belum ada lokasi dari ponsel peminjam.<?php endif; ?>
                    <?php if($trk->ended_at): ?> Pelacakan selesai <?php echo e(fmt_dt($trk->ended_at)); ?>.<?php endif; ?>
                </div>
                <a href="<?php echo e(route('admin.track.index', ['booking' => $booking->id])); ?>" class="btn btn-outline-primary w-100"><i class="bi bi-signpost-split me-1"></i>Lihat di Lacak Kendaraan</a>
            </div>
        </div>
        <?php endif; ?>
        <?php if($canDecide || $canCancel): ?>
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-lightning-charge me-2"></i>Tindakan</h3></div>
            <div class="body d-grid gap-2">
                <?php if($canDecide): ?>
                    <form method="POST" action="<?php echo e(route('admin.bookings.approve', $booking)); ?>" data-confirm="Setujui peminjaman ini?"><?php echo csrf_field(); ?>
                        <button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                    </form>
                    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                <?php endif; ?>
                <?php if($canReschedule): ?>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rescheduleModal"><i class="bi bi-calendar2-week me-1"></i>Ubah Tanggal Ambil</button>
                <?php endif; ?>
                <?php if($canReschedule): ?>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changeVehicleModal"><i class="bi bi-arrow-left-right me-1"></i>Ganti Kendaraan</button>
                <?php endif; ?>
                <?php if($canCancel): ?>
                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-slash-circle me-1"></i>Batalkan</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($co || $ci): ?>
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-speedometer2 me-2"></i>Isi / Koreksi Odometer</h3></div>
            <div class="body">
                <p class="small text-muted">Baca angka odometer dari foto bukti, lalu isi di sini. Setiap pengisian/koreksi wajib diberi alasan dan tercatat permanen di catatan log.</p>
                <form method="POST" action="<?php echo e(route('admin.bookings.correct-odometer', $booking)); ?>" data-confirm="Koreksi odometer? Perubahan dicatat di catatan log."><?php echo csrf_field(); ?>
                    <div class="mb-2">
                        <label class="form-label">Bagian</label>
                        <select name="field" class="form-select">
                            <?php if($co): ?><option value="start">Odometer awal (<?php echo e($co->odometer_start !== null ? fmt_km($co->odometer_start) : 'belum diisi'); ?>)</option><?php endif; ?>
                            <?php if($ci): ?><option value="end">Odometer akhir (<?php echo e($ci->odometer_end !== null ? fmt_km($ci->odometer_end) : 'belum diisi'); ?>)</option><?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nilai Baru (km)</label>
                        <input type="number" step="0.1" min="0" name="value" class="form-control <?php $__errorArgs = ['value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                        <?php $__errorArgs = ['value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan Koreksi</label>
                        <textarea name="note" rows="2" class="form-control <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required minlength="5"></textarea>
                        <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <button class="btn btn-warning w-100">Simpan Koreksi</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="ad-card">
            <div class="head"><h3><i class="bi bi-clock-history me-2"></i>Riwayat Status</h3></div>
            <div class="body">
                <ul class="timeline mb-0">
                    <?php $__empty_1 = true; $__currentLoopData = $booking->histories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li>
                            <div class="fw-semibold"><?php echo e($h->to_status->label()); ?></div>
                            <div class="when"><?php echo e(fmt_dt($h->created_at)); ?> · <?php echo e($h->changer?->name ?? 'Sistem'); ?></div>
                            <?php if($h->note): ?><div class="small"><?php echo e($h->note); ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="text-muted">Belum ada riwayat.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="<?php echo e(route('admin.bookings.reject', $booking)); ?>" class="modal-content"><?php echo csrf_field(); ?>
        <div class="modal-header"><h5 class="modal-title">Tolak Peminjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
            <textarea name="reason" rows="3" class="form-control" maxlength="500" required></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Tolak Peminjaman</button></div>
    </form></div>
</div>


<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="<?php echo e(route('admin.bookings.cancel', $booking)); ?>" class="modal-content"><?php echo csrf_field(); ?>
        <div class="modal-header"><h5 class="modal-title">Batalkan Peminjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Alasan (opsional)</label>
            <textarea name="reason" rows="3" class="form-control" maxlength="500"></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-secondary">Batalkan Peminjaman</button></div>
    </form></div>
</div>


<div class="modal fade" id="changeVehicleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="<?php echo e(route('admin.bookings.change-vehicle', $booking)); ?>" class="modal-content"><?php echo csrf_field(); ?>
        <div class="modal-header"><h5 class="modal-title">Ganti Kendaraan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Kendaraan pengganti (yang sedang tersedia)</label>
            <select name="vehicle_id" class="form-select" required>
                <option value="">Pilih kendaraan</option>
                <?php $__currentLoopData = $replacements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($r->id); ?>"><?php echo e($r->display_name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($replacements->isEmpty()): ?><div class="form-text text-danger">Tidak ada kendaraan lain yang tersedia saat ini.</div><?php endif; ?>
            <div class="form-text mt-2">Peminjam akan diberi tahu. Sistem memeriksa ulang ketersediaan saat menyimpan.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Ganti Kendaraan</button></div>
    </form></div>
</div>


<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="<?php echo e(route('admin.bookings.reschedule', $booking)); ?>" class="modal-content"><?php echo csrf_field(); ?>
        <div class="modal-header"><h5 class="modal-title">Ubah Tanggal Ambil</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <div><label class="form-label">Tanggal Pengambilan</label>
                <input type="text" name="pickup_date" class="form-control js-date" data-min="today" value="<?php echo e($booking->pickup_date->format('Y-m-d')); ?>" required></div>
            <div class="form-text mt-2">Hanya tanggal. Tidak ada tanggal pengembalian: kendaraan dianggap terpakai sampai dikembalikan.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Tanggal</button></div>
    </form></div>
</div>
<?php if($booking->start_lat !== null && $booking->dest_lat !== null): ?>
<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var start = [<?php echo e($booking->start_lat); ?>, <?php echo e($booking->start_lng); ?>], dest = [<?php echo e($booking->dest_lat); ?>, <?php echo e($booking->dest_lng); ?>];
  var encoded = <?php echo json_encode($booking->route_polyline, 15, 512) ?>;
  function decode(str) { // polyline presisi 5 (OSRM/Google)
    var i = 0, lat = 0, lng = 0, out = [];
    while (i < str.length) {
      var b, shift = 0, res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lat += (res & 1) ? ~(res >> 1) : (res >> 1);
      shift = 0; res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lng += (res & 1) ? ~(res >> 1) : (res >> 1);
      out.push([lat / 1e5, lng / 1e5]);
    }
    return out;
  }
  var map = L.map('routeMap').setView(start, 12);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
  L.marker(start).addTo(map).bindPopup('Titik awal');
  L.marker(dest).addTo(map).bindPopup('Tujuan');
  var pts = [start, dest];
  if (encoded) { pts = decode(encoded); L.polyline(pts, { color: '#2563eb', weight: 5, opacity: .85 }).addTo(map); }
  map.fitBounds(L.latLngBounds(pts.concat([start, dest])), { padding: [24, 24] });
})();
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/bookings/show.blade.php ENDPATH**/ ?>