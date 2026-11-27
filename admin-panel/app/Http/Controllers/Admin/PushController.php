<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\PushSubscription;
use App\Services\WebPush\WebPushClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Notifikasi peramban admin: polling (bunyi + getar saat dasbor terbuka) dan langganan Web Push (saat tertutup). */
class PushController extends Controller
{
    /** Jenis notifikasi yang membunyikan alarm. */
    public const ALERT_TYPES = ['booking_created', 'user_registered', 'trip_location_off', 'trip_signal_lost', 'trip_not_started',
        'trip_ignored', 'trip_arrived', 'trip_destination_changed'];

    /** Peringatan perjalanan yang bunyinya harus keras dan toast-nya menetap sampai ditutup. */
    public const CRITICAL_TYPES = ['trip_location_off', 'trip_signal_lost', 'trip_ignored'];

    /** GET /admin/notifikasi/baru?after=ID */
    public function poll(Request $request): JsonResponse
    {
        $after = max(0, (int) $request->query('after', 0));
        $uid = $request->user()->id;

        $items = AppNotification::query()->where('user_id', $uid)->where('id', '>', $after)
            ->orderBy('id')->limit(20)->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'alert' => in_array($n->type, self::ALERT_TYPES, true),
                'critical' => in_array($n->type, self::CRITICAL_TYPES, true),
                'title' => $n->title,
                'body' => $n->body,
                'url' => str_starts_with($n->type, 'trip_') && isset($n->data['booking_id'])
                    ? route('admin.track.index', ['booking' => $n->data['booking_id']], false)
                    : (isset($n->data['booking_id']) ? route('admin.bookings.show', $n->data['booking_id'], false) : route('admin.notifications.index', [], false)),
            ])->values();

        return response()->json([
            'latest_id' => (int) (AppNotification::where('user_id', $uid)->max('id') ?? 0),
            'unread' => AppNotification::where('user_id', $uid)->unread()->count(),
            'trip_alerts' => \App\Models\TripAlert::query()->unresolved()->count(),
            'items' => $items,
        ]);
    }

    public function key(WebPushClient $client): JsonResponse
    {
        return response()->json(['key' => $client->publicKey()]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $d = $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($d['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $d['endpoint'],
                'p256dh' => $d['keys']['p256dh'],
                'auth' => $d['keys']['auth'],
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
                'failure_count' => 0,
            ]
        );

        return response()->json(['message' => 'Notifikasi peramban diaktifkan di perangkat ini.'], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $d = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint_hash', PushSubscription::hashEndpoint($d['endpoint']))->delete();

        return response()->json(['message' => 'Notifikasi peramban dimatikan di perangkat ini.']);
    }

    /** Kirim notifikasi uji ke semua perangkat milik admin ini dan laporkan hasil NYATA dari layanan push. */
    public function test(Request $request, WebPushClient $client): JsonResponse
    {
        $subs = PushSubscription::where('user_id', $request->user()->id)->get();
        if ($subs->isEmpty()) {
            return response()->json(['message' => 'Belum ada perangkat yang berlangganan.'], 422);
        }

        $results = $subs->map(function ($s) use ($client) {
            $r = $client->send($s, ['title' => 'Tes notifikasi ASDrive', 'body' => 'Jika Anda melihat ini, notifikasi peramban berfungsi.', 'url' => '/admin', 'tag' => 'tes']);
            if ($r['gone']) {
                $s->delete();
            }

            return ['perangkat' => mb_substr((string) $s->user_agent, 0, 60), 'diterima_layanan_push' => $r['ok'], 'http' => $r['http'], 'catatan' => $r['message']];
        })->all();

        return response()->json(['message' => 'Hasil dari layanan push (diterima layanan belum berarti tampil di layar).', 'hasil' => $results]);
    }
}
