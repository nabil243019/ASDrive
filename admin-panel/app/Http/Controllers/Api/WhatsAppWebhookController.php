<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\NotificationDelivery;
use App\Services\IntegrationLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Webhook WhatsApp Cloud API.
 *  GET  : verifikasi langganan (hub.verify_token).
 *  POST : status pesan (sent/delivered/read/failed); tanda tangan X-Hub-Signature-256 WAJIB valid.
 * Hanya webhook ini yang boleh menaikkan status menjadi "delivered".
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $expected = (string) config('notifications.whatsapp.verify_token');

        if ($expected !== ''
            && $request->query('hub_mode') === 'subscribe'
            && hash_equals($expected, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, IntegrationLogger $log): Response
    {
        $secret = (string) config('notifications.whatsapp.app_secret');
        if ($secret === '') {
            return response('Webhook belum dikonfigurasi.', 503);
        }

        $given = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $given)) {
            $log->record('whatsapp', 'webhook', false, 401, null, 'Tanda tangan webhook tidak valid');

            return response('Tanda tangan tidak valid.', 401);
        }

        $updated = 0;
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $st) {
                    $updated += $this->applyStatus($st);
                }
            }
        }

        $log->record('whatsapp', 'webhook', true, 200, null, null, ['updated' => $updated]);

        return response('OK', 200);
    }

    /** @param  array<string, mixed>  $st */
    private function applyStatus(array $st): int
    {
        $id = (string) ($st['id'] ?? '');
        if ($id === '' || ! ($d = NotificationDelivery::where('provider_reference', $id)->first())) {
            return 0;
        }

        $ts = isset($st['timestamp']) ? now()->setTimestamp((int) $st['timestamp']) : now();

        switch ($st['status'] ?? '') {
            case 'delivered':
            case 'read':
                if ($d->status !== DeliveryStatus::Delivered) {
                    $d->update(['status' => DeliveryStatus::Delivered->value, 'delivered_at' => $ts, 'last_error' => null]);
                }
                break;
            case 'failed':
                $err = $st['errors'][0]['title'] ?? $st['errors'][0]['message'] ?? 'Gagal menurut WhatsApp';
                // Tidak menurunkan status "delivered" yang sudah terbukti.
                if ($d->status !== DeliveryStatus::Delivered) {
                    $d->update(['status' => DeliveryStatus::Failed->value, 'failed_at' => $ts, 'last_error' => mb_substr((string) $err, 0, 300)]);
                }
                break;
            default:
                return 0;
        }

        return 1;
    }
}
