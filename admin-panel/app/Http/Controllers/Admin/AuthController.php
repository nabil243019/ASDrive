<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PilihGuardSesi;
use App\Services\AuditLogger;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function showLogin(): View
    {
        // Halaman masuk selalu dapat dibuka: admin dan teknisi boleh masuk bersamaan (sesi terpisah).
        return view('auth.login', [
            'sudahAdmin' => Auth::guard(PilihGuardSesi::ADMIN)->user(),
            'sudahTeknisi' => Auth::guard(PilihGuardSesi::TEKNISI)->user(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        // Isian "email" boleh berisi email ATAU ID Karyawan (akun tanpa email masuk dengan ID Karyawan).
        // is_active = true: akun nonaktif tidak dapat masuk.
        $account = User::findForLogin($credentials['email']);
        // Admin masuk lewat guard "web" (/admin), teknisi lewat guard "portal" (/app): dua login dapat hidup bersamaan.
        $guardName = $account && $account->isAdmin() ? PilihGuardSesi::ADMIN : PilihGuardSesi::TEKNISI;
        $guard = Auth::guard($guardName);

        if (! $account || ! $guard->attempt(['id' => $account->id, 'password' => $credentials['password'], 'is_active' => true, 'approval_status' => 'approved'], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email/ID Karyawan atau kata sandi salah, atau akun dinonaktifkan.']);
        }

        // ID sesi sudah diganti oleh guard (anti session-fixation). Token CSRF sengaja TIDAK diputar di sini,
        // supaya formulir terbuka milik login lain (mis. admin) di browser yang sama tidak kedaluwarsa.
        $user = $guard->user();
        $this->audit->log('auth.login', $user, null, ['channel' => 'web'], $user);

        // Administrator -> dasbor; teknisi/karyawan -> aplikasi web ASDrive. "intended" hanya dipakai bila sesuai perannya.
        $home = $user->isAdmin() ? route('admin.dashboard') : route('app.home');
        $intended = $request->session()->pull('url.intended');
        $area = $user->isAdmin() ? '/admin' : '/app';
        if ($intended && str_starts_with((string) parse_url($intended, PHP_URL_PATH), $area)) {
            return redirect($intended);
        }

        return redirect($home);
    }

    /** Keluar dari area saat ini saja (admin di /keluar, teknisi di /app/keluar); login area lain tetap hidup. */
    public function logout(Request $request): RedirectResponse
    {
        $current = Auth::getDefaultDriver();
        $other = $current === PilihGuardSesi::ADMIN ? PilihGuardSesi::TEKNISI : PilihGuardSesi::ADMIN;
        $user = Auth::guard($current)->user();
        $this->audit->log('auth.logout', $user, null, ['channel' => 'web'], $user);

        Auth::guard($current)->logout();

        if (Auth::guard($other)->check()) {
            $request->session()->migrate(true);
        } else {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }
}
