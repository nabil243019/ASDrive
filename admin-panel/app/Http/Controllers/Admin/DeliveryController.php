<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationDelivery;
use App\Models\NotificationDelivery;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_keys(DeliveryStatus::options()))],
            'channel' => ['nullable', 'in:email,push,whatsapp'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $deliveries = NotificationDelivery::query()
            ->with(['user:id,name,email', 'booking:id'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->input('channel')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->string('q')->toString()).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $t)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)->orWhere('email', 'like', $t)));
            })
            ->when($request->filled('date_from'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->input('date_from'))->startOfDay()))
            ->when($request->filled('date_to'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->input('date_to'))->endOfDay()))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $summary = NotificationDelivery::query()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.deliveries.index', ['deliveries' => $deliveries, 'summary' => $summary]);
    }

    /** Antrekan ulang pengiriman yang gagal/dilewati (mis. setelah kredensial diperbaiki). */
    public function retry(NotificationDelivery $delivery): RedirectResponse
    {
        if (! in_array($delivery->status, [DeliveryStatus::Failed, DeliveryStatus::Skipped], true)) {
            return back()->with('error', 'Hanya pengiriman berstatus Gagal atau Dilewati yang dapat diulang.');
        }

        $delivery->update(['status' => DeliveryStatus::Queued->value, 'attempts' => 0, 'last_error' => null, 'failed_at' => null]);
        SendNotificationDelivery::dispatch($delivery->id);
        $this->audit->log('notification.retried', $delivery, null, ['channel' => $delivery->channel]);

        return back()->with('success', 'Pengiriman diantrekan ulang. Muat ulang halaman untuk melihat hasilnya.');
    }
}
