<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Support\Settings;

class BookingController extends Controller
{
    private const WITH = ['vehicle', 'user', 'approver', 'checkout', 'checkin', 'destinationChanges'];

    public function __construct(private BookingService $bookings) {}

    /**
     * Teknisi: hanya pesanan miliknya. Admin: semua pesanan.
     * Filter: ?status=pending&scope=active|upcoming|history
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Booking::query()
            ->with(self::WITH)
            ->when(! $user->isAdmin(), fn ($q) => $q->forUser($user))
            ->when($request->filled('status') && BookingStatus::tryFrom($request->string('status')->toString()), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->string('scope')->toString() === 'active', fn ($q) => $q->whereIn('status', BookingStatus::activeValues()))
            ->when($request->string('scope')->toString() === 'history', function ($q) use ($user) {
                $q->whereIn('status', BookingStatus::finishedValues());
                // Riwayat di aplikasi karyawan hanya sebatas masa retensi (bawaan 7 hari); admin melihat ringkasan semuanya.
                $days = Settings::int('retention.detail_days');
                if (! $user->isAdmin() && $days > 0) {
                    $q->where('finished_at', '>=', now()->subDays($days));
                }
            })
            ->orderByDesc('pickup_date')
            ->orderByDesc('id');

        return BookingResource::collection($query->paginate(min(50, max(5, (int) $request->input('per_page', 20)))));
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookings->create($request->user(), $request->validated());

        return (new BookingResource($booking->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('view', $booking);

        return new BookingResource($booking->load([...self::WITH, 'photos', 'histories']));
    }

    public function cancel(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('cancel', $booking);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        return new BookingResource($this->bookings->cancel($booking, $request->user(), $data['reason'] ?? null)->load(self::WITH));
    }

    public function approve(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('approve', $booking);

        return new BookingResource($this->bookings->approve($booking, $request->user())->load(self::WITH));
    }

    public function reject(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('reject', $booking);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return new BookingResource($this->bookings->reject($booking, $request->user(), $data['reason'])->load(self::WITH));
    }
}
