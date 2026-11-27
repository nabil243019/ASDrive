<?php

namespace App\Http\Controllers\Portal;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use App\Services\BookingService;
use App\Services\DestinationService;
use App\Services\Notifications\Channels\WhatsAppChannel;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Halaman utama aplikasi web ASDrive untuk teknisi/karyawan: beranda, kendaraan, notifikasi, profil. */
class PortalController extends Controller
{
    public function __construct(private BookingService $bookings, private DestinationService $destinations, private AuditLogger $audit) {}

    public function home(Request $request): View
    {
        $user = $request->user();
        $mine = Booking::query()->with(['vehicle', 'checkout'])->forUser($user)->whereIn('status', BookingStatus::activeValues())
            ->orderByRaw("case status when 'in_use' then 0 when 'approved' then 1 else 2 end")->orderBy('pickup_date')->get();
        $overview = collect($this->bookings->vehicleOverview($user->id));

        return view('portal.home', [
            'active' => $mine,
            'inUse' => $mine->firstWhere('status', BookingStatus::InUse),
            'available' => $overview->where('is_available', true)->count(),
            'totalVehicles' => $overview->count(),
            'frequent' => $this->destinations->frequent($user, 5),
        ]);
    }

    public function vehicles(Request $request): View
    {
        return view('portal.vehicles', ['overview' => $this->bookings->vehicleOverview($request->user()->id)]);
    }

    public function vehicle(Request $request, Vehicle $vehicle): View
    {
        $item = collect($this->bookings->vehicleOverview($request->user()->id))->firstWhere('id', $vehicle->id);
        abort_unless($item, 404);

        return view('portal.vehicle', ['v' => $item, 'vehicle' => $vehicle]);
    }

    public function notifications(Request $request): View
    {
        $items = AppNotification::query()->where('user_id', $request->user()->id)->latest('id')->paginate(30);

        return view('portal.notifications', ['items' => $items]);
    }

    public function profile(Request $request): View
    {
        return view('portal.profile', ['user' => $request->user(), 'pushSubs' => \App\Models\PushSubscription::where('user_id', $request->user()->id)->count()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'email_notifications' => ['nullable', 'boolean'],
        ], [
            'phone.required' => 'Nomor telepon wajib diisi.',
        ]);

        $user = $request->user();
        $number = $data['whatsapp_number'] ?? null;
        $normalized = $number ? WhatsAppChannel::normalizeNumber($number) : null;
        if ($number && ! $normalized) {
            throw ValidationException::withMessages(['whatsapp_number' => ['Nomor WhatsApp tidak valid. Contoh: 081234567890.']]);
        }
        $optIn = $request->boolean('whatsapp_opt_in');
        if ($optIn && ! $normalized) {
            throw ValidationException::withMessages(['whatsapp_opt_in' => ['Isi nomor WhatsApp terlebih dahulu.']]);
        }

        $user->phone = $data['phone'];
        $user->whatsapp_number = $normalized;
        $user->whatsapp_opt_in_at = $normalized && $optIn ? ($user->whatsapp_opt_in_at ?? now()) : null;
        $user->email_notifications = $request->boolean('email_notifications');
        $dirty = array_keys($user->getDirty());
        $user->save();
        $this->audit->log('profile.updated', $user, null, ['fields' => $dirty, 'channel' => 'web'], $user);

        return back()->with('success', 'Profil disimpan.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'max:100', Password::min(10)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Kata sandi saat ini salah.']]);
        }

        $user->password = $data['password'];
        $user->save();
        // Perangkat lain (token API & sesi lain) dikeluarkan; sesi ini tetap berjalan.
        $user->tokens()->delete();
        Auth::logoutOtherDevices($data['password']);
        $this->audit->log('auth.password_changed', $user, null, ['channel' => 'web'], $user);

        return back()->with('success', 'Kata sandi berhasil diubah. Perangkat lain telah dikeluarkan.');
    }
}
