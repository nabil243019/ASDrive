<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\PushSubscription;
use App\Services\WebPush\WebPushClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Notifikasi peramban teknisi: polling saat halaman terbuka + langganan Web Push saat tertutup. */
class PortalPushController extends Controller
{
    public function poll(Request $request): JsonResponse
    {
        $after = max(0, (int) $request->query('after', 0));
        $uid = $request->user()->id;

        $items = AppNotification::query()->where('user_id', $uid)->where('id', '>', $after)->orderBy('id')->limit(20)->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'url' => isset($n->data['booking_id']) ? route('app.bookings.show', $n->data['booking_id'], false) : route('app.notifications', [], false),
            ])->values();

        return response()->json([
            'latest_id' => (int) (AppNotification::where('user_id', $uid)->max('id') ?? 0),
            'unread' => AppNotification::where('user_id', $uid)->unread()->count(),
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

        return response()->json(['message' => 'Notifikasi diaktifkan di perangkat ini.'], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $d = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint_hash', PushSubscription::hashEndpoint($d['endpoint']))->delete();

        return response()->json(['message' => 'Notifikasi dimatikan di perangkat ini.']);
    }
}
