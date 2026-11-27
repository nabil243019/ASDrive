<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalendarDataRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingCalendarService;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\InspectionService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const SORTABLE = ['id', 'pickup_date', 'status', 'created_at'];

    public function __construct(
        private BookingService $bookings,
        private InspectionService $inspections,
        private BookingCalendarService $calendar,
    ) {}

    public function index(Request $request): View
    {
        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'pickup_date';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        $bookings = Booking::query()
            ->with(['user:id,name', 'vehicle:id,brand,model,license_plate', 'checkin'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($w) => $w->where('plate_snapshot', 'like', $term)
                    ->orWhere('vehicle_name_snapshot', 'like', $term)
                    ->orWhere('destination', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->when($request->filled('status') && BookingStatus::tryFrom($request->string('status')->toString()), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->where('pickup_date', '>=', Carbon::parse($request->input('date_from'))->toDateString()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('pickup_date', '<=', Carbon::parse($request->input('date_to'))->toDateString()))
            ->orderBy($sort, $dir)
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => BookingStatus::options(),
            'vehicles' => Vehicle::orderBy('brand')->orderBy('model')->get(),
            'users' => User::technicians()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.bookings.create', [
            'office' => \App\Support\Settings::office(),
            'technicians' => User::technicians()->active()->orderBy('name')->get(),
            'overview' => collect($this->bookings->vehicleOverview()),
            'maxAdvanceDays' => \App\Support\Settings::int('booking.max_advance_days'),
        ]);
    }

    /** Admin membuat pesanan atas nama teknisi (mis. permintaan lewat telepon). */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $extra = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $requester = User::technicians()->active()->find($extra['user_id']);
        if (! $requester) {
            return back()->withInput()->withErrors(['user_id' => 'Peminjam harus berupa teknisi aktif.']);
        }

        try {
            $booking = $this->bookings->create($requester, $request->validated());

            if ($request->boolean('auto_approve')) {
                $this->bookings->approve($booking, $request->user());
            }
        } catch (BookingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Pesanan berhasil dibuat.');
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'user', 'vehicle', 'approver', 'histories.changer',
            'checkout.performer', 'checkout.verifier', 'checkin.performer', 'checkin.verifier', 'photos', 'destinationChanges.user',
        ]);

        $replacements = in_array($booking->status->value, ['pending', 'approved'], true)
            ? $this->bookings->availableVehicles()->where('id', '!=', $booking->vehicle_id)->values()
            : collect();

        return view('admin.bookings.show', ['booking' => $booking, 'replacements' => $replacements]);
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->bookings->approve($booking, $request->user()), 'Pesanan disetujui.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->run(fn () => $this->bookings->reject($booking, $request->user(), $data['reason']), 'Pesanan ditolak.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        return $this->run(fn () => $this->bookings->cancel($booking, $request->user(), $data['reason'] ?? null), 'Pesanan dibatalkan.');
    }

    public function changeVehicle(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['vehicle_id' => ['required', 'integer']], ['vehicle_id.required' => 'Pilih kendaraan pengganti.']);

        return $this->run(fn () => $this->bookings->changeVehicle($booking, $request->user(), (int) $data['vehicle_id']), 'Kendaraan pesanan diganti.');
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['pickup_date' => ['required', 'date_format:Y-m-d']], [
            'pickup_date.required' => 'Tanggal ambil wajib diisi.',
            'pickup_date.date_format' => 'Format tanggal ambil tidak valid.',
        ]);

        return $this->run(
            fn () => $this->bookings->reschedule($booking, $request->user(), Carbon::parse($data['pickup_date'])),
            'Tanggal ambil pesanan diperbarui.'
        );
    }

    public function verifyCheckout(Request $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->inspections->verifyCheckout($booking, $request->user()), 'Pengambilan kendaraan diverifikasi.');
    }

    public function verifyCheckin(Request $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->inspections->verifyCheckin($booking, $request->user()), 'Pengembalian kendaraan diverifikasi.');
    }

    public function correctOdometer(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'field' => ['required', 'in:start,end'],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        return $this->run(
            fn () => $this->inspections->correctOdometer($booking, $request->user(), $data['field'], (float) $data['value'], $data['note']),
            'Odometer dikoreksi dan dicatat di catatan log.'
        );
    }

    public function calendar(): View
    {
        return view('admin.bookings.calendar', [
            'vehicles' => Vehicle::orderBy('brand')->orderBy('model')->get(),
        ]);
    }

    /**
     * Data Kalender Jadwal: jumlah agenda aktif per tanggal untuk kisi bulan, dan (bila `date` diisi)
     * rincian tanggal itu. Dibaca langsung dari database setiap kali, sehingga selalu mengikuti perubahan
     * dari aplikasi teknisi maupun panel admin (halaman memanggilnya berkala).
     */
    public function calendarData(CalendarDataRequest $request): JsonResponse
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $request->input('month'));
        $vehicleId = $request->filled('vehicle_id') ? $request->integer('vehicle_id') : null;
        [$from, $to] = $this->calendar->gridRange($month);

        $payload = [
            'month' => $month->format('Y-m'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => (object) $this->calendar->daySummary($month, $vehicleId),
            'generated_at' => now()->format('H:i:s'),
            'detail' => null,
        ];

        if ($request->filled('date')) {
            $payload['detail'] = $this->calendar->dayDetail(CarbonImmutable::createFromFormat('!Y-m-d', $request->input('date')), $vehicleId);
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }

    private function run(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
