<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TripAlert;
use App\Models\TripTrack;
use App\Services\AuditLogger;
use App\Services\Tracking\TrackBoardService;
use App\Services\Tracking\TripAlertManager;
use App\Services\Tracking\TripTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lacak Kendaraan: pemantauan live posisi kendaraan lewat ponsel peminjam. */
class TrackController extends Controller
{
    public function __construct(
        private TrackBoardService $board,
        private TripAlertManager $alerts,
        private TripTrackingService $tracking,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.track.index', [
            'focus' => $request->integer('booking') ?: null,
            'office' => \App\Support\Settings::office(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->board->board($request->integer('focus') ?: null));
    }

    public function trail(Booking $booking): JsonResponse
    {
        return response()->json($this->board->trail($booking));
    }

    /** Riwayat perjalanan yang sudah selesai. */
    public function history(Request $request): View
    {
        $q = TripTrack::query()->whereNotIn('state', TripTrack::LIVE_STATES)->with(['booking.user', 'booking.vehicle'])
            ->withCount(['alerts as alerts_total'])->orderByDesc('ended_at');

        if ($s = trim((string) $request->query('q'))) {
            $q->whereHas('booking', fn ($b) => $b->where('plate_snapshot', 'like', "%{$s}%")->orWhere('destination', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")));
        }
        if ($request->query('hasil') === 'arrived') {
            $q->where('state', 'arrived');
        } elseif ($request->query('hasil') === 'ended') {
            $q->where('state', 'ended');
        }

        return view('admin.track.history', ['tracks' => $q->paginate(15)->withQueryString()]);
    }

    /** Menandai peringatan: ditangani (acknowledge) atau diselesaikan dengan catatan. */
    public function alert(Request $request, TripAlert $alert): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:acknowledge,resolve,note'],
            'note' => ['nullable', 'string', 'max:500', 'required_if:action,resolve,note'],
        ], ['note.required_if' => 'Catatan wajib diisi.']);

        $user = $request->user();
        $ok = match ($data['action']) {
            'acknowledge' => $this->alerts->acknowledge($alert, $user, $data['note'] ?? null),
            'resolve' => $this->alerts->resolveManual($alert, $user, $data['note']),
            'note' => (function () use ($alert, $user, $data) {
                $this->alerts->addNote($alert, $user, $data['note']);

                return true;
            })(),
        };
        if ($ok) {
            $this->audit->log('trip_alert.'.($data['action'] === 'resolve' ? 'resolved' : ($data['action'] === 'acknowledge' ? 'acknowledged' : 'noted')), $alert->booking, null, ['alert' => $alert->type, 'note' => $data['note'] ?? null]);
        }
        $msg = $ok ? 'Peringatan diperbarui.' : 'Peringatan sudah tidak dapat diubah.';

        return $request->expectsJson() ? response()->json(['ok' => $ok, 'message' => $msg]) : back()->with($ok ? 'success' : 'error', $msg);
    }

    /** Memunculkan alarm di ponsel peminjam (admin meminta peminjam menghubungi kantor). */
    public function ping(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:200']]);
        $alert = $this->tracking->pingDriver($booking, $request->user(), $data['message'] ?? null);
        $ok = $alert !== null;
        if ($ok) {
            $this->audit->log('trip.pinged', $booking, null, ['message' => $data['message'] ?? null]);
        }
        $msg = $ok ? 'Peringatan dikirim ke ponsel peminjam. Alarm berbunyi saat aplikasinya terhubung.' : 'Perjalanan ini sudah tidak dilacak.';

        return $request->expectsJson() ? response()->json(['ok' => $ok, 'message' => $msg]) : back()->with($ok ? 'success' : 'error', $msg);
    }

    /** Mengakhiri pelacakan secara manual (mis. aplikasi bermasalah, tujuan sudah dikonfirmasi lewat telepon). */
    public function end(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:300']], ['note.required' => 'Alasan mengakhiri pelacakan wajib diisi.']);
        $wasLive = (bool) $booking->track()->first()?->isLive();
        $this->tracking->end($booking, 'manual', 'Pelacakan diakhiri admin: '.$data['note']);
        $ok = $wasLive;
        if ($ok) {
            $this->audit->log('trip.ended_manual', $booking, null, ['note' => $data['note']]);
        }
        $msg = $ok ? 'Pelacakan diakhiri. Aplikasi peminjam akan berhenti membagikan lokasi.' : 'Perjalanan ini tidak sedang dilacak.';

        return $request->expectsJson() ? response()->json(['ok' => $ok, 'message' => $msg]) : back()->with($ok ? 'success' : 'error', $msg);
    }
}
