<?php
/*
 * FIXTURE KHUSUS PENGUJIAN UI LOKAL (bukan bagian produk, tidak dijalankan oleh db:seed).
 * Dipanggil oleh reset_dev.sh setelah migrate:fresh. Kata sandi dibaca dari environment.
 */
use App\Enums\UserRole;
use App\Models\User;
use App\Models\Vehicle;

$pw = getenv('UI_ADMIN_PASSWORD');
if (! $pw) { fwrite(STDERR, "UI_ADMIN_PASSWORD kosong\n"); exit(1); }

$mk = function (string $name, string $email, UserRole $role, ?string $nik) use ($pw) {
    $u = new User(['name' => $name, 'email' => $email, 'phone' => '081200000001', 'employee_id' => $nik, 'password' => $pw]);
    $u->role = $role; $u->is_active = true; $u->approval_status = 'approved'; $u->email_verified_at = now(); $u->save();
};
$mk('Admin Uji', getenv('UI_ADMIN_EMAIL') ?: 'admin.uji@example.test', UserRole::Admin, null);
$mk('Teknisi Uji', 'teknisi.uji@example.test', UserRole::Technician, 'UJI-001');
$mk('Teknisi Dua', 'teknisi.dua@example.test', UserRole::Technician, 'UJI-002');

foreach ([['Toyota', 'Avanza', 'B 1001 UJI'], ['Mitsubishi', 'Xpander', 'B 1002 UJI'], ['Suzuki', 'APV', 'B 1003 UJI']] as [$b, $m, $p]) {
    $v = new Vehicle(['brand' => $b, 'model' => $m, 'license_plate' => Vehicle::normalizePlate($p), 'fuel_type' => 'Bensin', 'status' => 'available']);
    $v->save();
}
echo "fixture uji dibuat\n";
