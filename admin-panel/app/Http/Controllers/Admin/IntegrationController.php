<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationLog;
use App\Services\Notifications\DeliveryDispatcher;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Menampilkan KESIAPAN konfigurasi tiap integrasi (tanpa menampilkan rahasia) dan log kegagalan. */
class IntegrationController extends Controller
{
    public function index(Request $request, DeliveryDispatcher $dispatcher): View
    {
        $channels = [];
        foreach (['email' => 'Email', 'push' => 'Push (Firebase FCM)', 'whatsapp' => 'WhatsApp Business', 'webpush' => 'Notifikasi Peramban (Web Push)'] as $key => $label) {
            $ch = $dispatcher->channel($key);
            $channels[] = ['label' => $label, 'configured' => $ch->isConfigured(), 'hint' => $ch->configurationHint()];
        }

        $lastSeen = \App\Models\TripTrack::query()->live()->max('last_seen_at');
        $tracking = ['live' => \App\Models\TripTrack::query()->live()->count(), 'last_seen' => $lastSeen];

        $logs = IntegrationLog::query()
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')->toString()))
            ->when($request->boolean('only_errors'), fn ($q) => $q->where('status', 'error'))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.deliveries.integrations', [
            'channels' => $channels, 'tracking' => $tracking, 'logs' => $logs,
            'queueDriver' => config('queue.default'),
            'mailer' => config('mail.default'),
        ]);
    }
}
