<?php $__env->startSection('title', 'Ambil Kendaraan'); ?>

<?php $__env->startSection('content'); ?>

<a href="<?php echo e(route('app.bookings.show', $booking)); ?>" class="small d-inline-block mb-2">
    <i class="bi bi-arrow-left"></i> Rincian peminjaman
</a>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">

        <h2 class="pt-page-title">Ambil Kendaraan</h2>

        <p class="pt-page-sub">
            <?php echo e($b['vehicle_name']); ?> · <?php echo e($b['license_plate']); ?>
            <br>
            Tujuan: <?php echo e($b['destination']); ?>
        </p>

        <div id="bkError" class="alert alert-danger" hidden role="alert"></div>

        <!-- STEP FOTO ODOMETER -->
        <div id="stepPhoto">

            <div class="ad-card mb-3">

                <div class="head">
                    <h3>
                        <i class="bi bi-speedometer me-2"></i>Foto Odometer
                    </h3>
                </div>

                <div class="body">

                    <?php echo $__env->make('portal._photo_widget', ['pid' => 'ph'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                </div>

            </div>

            <div class="pt-sticky">

                <button
                    type="button"
                    id="coSend"
                    class="btn btn-primary btn-pt w-100"
                    disabled
                >
                    <i class="bi bi-cloud-upload me-1"></i>
                    Kirim & Mulai Perjalanan
                </button>

            </div>

        </div>


        <!-- STEP LOKASI -->
        <div id="stepLocation" hidden>

            <div class="ad-card">

                <div class="body text-center py-4">

                    <div class="fs-1 text-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>

                    <h3 class="h5">
                        Foto terkirim. Kendaraan siap dipakai.
                    </h3>

                    <p class="text-muted">
                        Sekarang nyalakan lokasi perangkat anda dan biarkan halaman ASDrive tetap terbuka selama perjalanan
                    </p>

                    <div
                        id="locMsg"
                        class="alert alert-warning text-start"
                        hidden
                    ></div>

                    <button
                        type="button"
                        id="locGo"
                        class="btn btn-primary btn-pt w-100"
                    >
                        <i class="bi bi-geo-alt-fill me-1"></i>
                        Nyalakan Lokasi & Mulai
                    </button>

                </div>

            </div>

        </div>

    </div>
</div>

<?php $__env->stopSection(); ?>


<?php $__env->startPush('scripts'); ?>

<script src="<?php echo e(asset('js/portal-inspect.js')); ?>?v=<?php echo e(filemtime(public_path('js/portal-inspect.js'))); ?>"></script>

<script>
(function () {

    var err = document.getElementById('bkError');
    var send = document.getElementById('coSend');

    var photo = PT.photoWidget(
        document.getElementById('ph')
    );

    var booking = <?php echo json_encode($b['id'], 15, 512) ?>;

    // Memantau perubahan foto
    photo.onChange(function (b) {
        send.disabled = !b;
    });

    // Mengirim foto odometer
    send.addEventListener('click', function () {

        var f = new FormData();

        f.append(
            'odometer_photo',
            photo.blob(),
            'odometer.jpg'
        );

        PT.sendInspection(
            '/bookings/' + booking + '/checkout',
            f,
            send,
            err
        ).then(function (r) {

            if (!r.ok) {

                PT.showError(err, PT.errorText(r));

                if (
                    r.data &&
                    r.data.errors &&
                    r.data.errors.odometer_photo
                ) {
                    photo.reset();
                }

                return;
            }

            document.getElementById('stepPhoto').hidden = true;

            document.getElementById('stepLocation').hidden = false;

            window.scrollTo(0, 0);

            var b = (r.data.booking || r.data.data || {});

            window.__ptNew = {
                id: booking,
                destLat: b.dest_lat,
                destLng: b.dest_lng
            };

        });

    });


    // Mengaktifkan GPS dan memulai perjalanan
    document.getElementById('locGo').addEventListener('click', function () {

        var btn = this;
        var msg = document.getElementById('locMsg');

        PT.busy(btn, true, 'Menyalakan…');

        PT.tracker.start(booking, {

            userInitiated: true,

            destLat: (window.__ptNew || {}).destLat,

            destLng: (window.__ptNew || {}).destLng

        }).then(function (st) {

            if (st && (st.phase === 'running')) {

                location.href = <?php echo json_encode(route('app.bookings.show', $booking, false)) ?>;

                return;
            }

            PT.busy(btn, false);

            msg.hidden = false;

            msg.textContent = (st && st.message) ||
                'Lokasi belum menyala. Izinkan lokasi di peramban lalu coba lagi.';

        });

    });

})();
</script>

<?php $__env->stopPush(); ?>


<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/checkout.blade.php ENDPATH**/ ?>