<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Pencatat audit. Setiap tindakan penting (pesanan, pengambilan, pengembalian,
 * koreksi odometer, perubahan kendaraan/pengguna/pelacakan, dsb.) dicatat di sini.
 */
class AuditLogger
{
    private const HIDDEN = ['password', 'remember_token', 'token'];

    public function log(
        string $action,
        ?Model $subject = null,
        ?array $old = null,
        ?array $new = null,
        ?User $actor = null,
    ): AuditLog {
        $actor ??= auth()->user();
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old === null ? null : Arr::except($old, self::HIDDEN),
            'new_values' => $new === null ? null : Arr::except($new, self::HIDDEN),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    /** Label tindakan dalam bahasa Indonesia untuk tampilan. */
    public static function label(string $action): string
    {
        return match ($action) {
            'booking.created' => 'Pesanan dibuat',
            'booking.approved' => 'Pesanan disetujui',
            'booking.rejected' => 'Pesanan ditolak',
            'booking.cancelled' => 'Pesanan dibatalkan',
            'settings.geo_updated' => 'Pengaturan peta diperbarui',
            'booking.rescheduled' => 'Tanggal ambil diubah',
            'booking.expired' => 'Pesanan dibatalkan otomatis (tidak diambil)',
            'booking.destination_changed' => 'Tujuan diganti di tengah perjalanan',
            'retention.purged' => 'Detail riwayat lama dihapus (retensi)',
            'settings.qr_regenerated' => 'Kode QR pengembalian dibuat ulang',
            'vehicle.checkout' => 'Pengambilan kendaraan',
            'vehicle.checkin' => 'Pengembalian kendaraan',
            'vehicle.checkout_verified' => 'Pengambilan diverifikasi',
            'vehicle.checkin_verified' => 'Pengembalian diverifikasi',
            'odometer.corrected' => 'Koreksi odometer',
            'vehicle.created' => 'Kendaraan ditambahkan',
            'vehicle.updated' => 'Data kendaraan diubah',
            'user.created' => 'Akun pengguna dibuat',
            'user.updated' => 'Akun pengguna diubah',
            'user.role_changed' => 'Peran pengguna diubah',
            'settings.updated' => 'Pengaturan sistem diubah',
            'auth.login' => 'Masuk ke sistem',
            'auth.logout' => 'Keluar dari sistem',
            'auth.password_changed' => 'Kata sandi diubah',
            'auth.password_reset_requested' => 'Permintaan reset kata sandi',
            'auth.password_reset' => 'Kata sandi direset',
            'profile.updated' => 'Profil/preferensi diubah',
            'notification.retried' => 'Pengiriman notifikasi diulang',
            'trip_alert.acknowledged' => 'Peringatan perjalanan ditangani',
            'trip_alert.resolved' => 'Peringatan perjalanan diselesaikan',
            'trip_alert.noted' => 'Catatan peringatan perjalanan',
            'trip.pinged' => 'Peringatan dikirim ke ponsel peminjam',
            'trip.ended_manual' => 'Pelacakan perjalanan diakhiri admin',
            'planned_route.saved' => 'Rute rencana disimpan',
            'planned_route.deleted' => 'Rute rencana dihapus',
            'report.exported' => 'Laporan diekspor',
            'booking.vehicle_changed' => 'Kendaraan pesanan diganti',
            default => $action,
        };
    }
}
