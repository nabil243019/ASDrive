<?php

namespace App\Http\Controllers\Portal;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\DestinationService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman peminjaman di aplikasi web teknisi. Datanya sama persis dengan API (BookingResource); aksinya lewat /app/api. */
class PortalBookingController extends Controller
{
    private const WITH = ['vehicle', 'user', 'approver', 'checkout', 'checkin', 'destinationChanges', 'photos', 'histories'];

    public function __construct(private BookingService $bookings, private DestinationService $destinations) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $request->query('tab') === 'riwayat' ? 'history' : 'active';

        $query = Booking::query()->with(['vehicle', 'checkout'])->forUser($user);
        if ($scope === 'active') {
            $query->whereIn('status', BookingStatus::activeValues())->orderBy('pickup_date')->orderBy('id');
        } else {
            $query->whereIn('status', BookingStatus::finishedValues());
            // Riwayat di aplikasi hanya sebatas masa simpan (bawaan 7 hari); ringkasan lengkap tetap ada di admin.
            $days = Settings::int('retention.detail_days');
            if ($days > 0) {
                $query->where('finished_at', '>=', now()->subDays($days));
            }
            $query->orderByDesc('finished_at')->orderByDesc('id');
        }

        return view('portal.bookings', [
            'scope' => $scope,
            'items' => $query->paginate(15)->withQueryString(),
            'retentionDays' => Settings::int('retention.detail_days'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('portal.book', [
            'office' => Settings::office(),
            'overview' => $this->bookings->vehicleOverview($user->id),
            'maxAdvanceDays' => Settings::int('booking.max_advance_days'),
            'frequent' => $this->destinations->frequent($user, 8),
            'preselect' => (int) $request->query('kendaraan', 0),
            'user' => $user,
        ]);
    }

    private function load(Request $request, Booking $booking): array
    {
        // Peminjaman orang lain: 404 (tidak membocorkan keberadaannya).
        abort_unless($booking->user_id === $request->user()->id, 404);
        $this->authorize('view', $booking);

        $booking->load(self::WITH);
        // Bentuk array murni (sama persis dengan keluaran API), termasuk relasi bersarang.
        $data = (new BookingResource($booking))->response($request)->getData(true)['data'];

        return [$booking, $data];
    }

    public function show(Request $request, Booking $booking): View
    {
        [$booking, $data] = $this->load($request, $booking);

        return view('portal.booking', ['b' => $data, 'booking' => $booking]);
    }

    public function checkout(Request $request, Booking $booking): View
    {
        [$booking, $data] = $this->load($request, $booking);
        abort_unless($data['can']['checkout'], 404, 'Kendaraan ini belum dapat diambil.');

        return view('portal.checkout', ['b' => $data, 'booking' => $booking]);
    }

    public function checkin(Request $request, Booking $booking): View
    {
        [$booking, $data] = $this->load($request, $booking);
        abort_unless($data['can']['checkin'], 404, 'Pengembalian hanya untuk kendaraan yang sedang dipakai.');

        return view('portal.checkin', ['b' => $data, 'booking' => $booking, 'office' => Settings::office()]);
    }

    public function destination(Request $request, Booking $booking): View
    {
        [$booking, $data] = $this->load($request, $booking);
        abort_unless($data['can']['change_destination'], 404, 'Tujuan hanya dapat diganti saat kendaraan sedang dipakai.');

        return view('portal.destination', [
            'b' => $data,
            'booking' => $booking,
            'office' => Settings::office(),
            'frequent' => $this->destinations->frequent($request->user(), 8),
        ]);
    }
}
