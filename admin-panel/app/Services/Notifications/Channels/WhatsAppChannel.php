<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\IntegrationLogger;
use App\Services\Notifications\DeliveryResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Business Platform (Cloud API). Hanya PESAN TEMPLATE yang sudah disetujui Meta,
 * dan hanya ke pengguna yang memberi persetujuan (opt-in). Status akhir (delivered/read/failed)
 * hanya berasal dari webhook penyedia; permintaan API yang diterima tetap berstatus "sent".
 */
class WhatsAppChannel implements Channel
{
    public function __construct(private IntegrationLogger $log) {}

    public function isConfigured(): bool
    {
        $c = config('notifications.whatsapp');

        return (bool) $c['enabled'] && ! empty($c['phone_number_id']) && ! empty($c['access_token']);
    }

    public function configurationHint(): string
    {
        return 'Set WHATSAPP_ENABLED=true, WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_ACCESS_TOKEN, WHATSAPP_WEBHOOK_VERIFY_TOKEN, WHATSAPP_APP_SECRET dan nama template yang sudah disetujui Meta.';
    }

    /** Normalisasi nomor ke format internasional tanpa "+" (mis. 62812...). Null bila tidak valid. */
    public static function normalizeNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    public function send(NotificationDelivery $delivery, User $user): DeliveryResult
    {
        $c = config('notifications.whatsapp');

        if (! $c['enabled']) {
            return DeliveryResult::skipped('WhatsApp dimatikan (WHATSAPP_ENABLED=false).');
        }
        if (! $this->isConfigured()) {
            return DeliveryResult::skipped('Kredensial WhatsApp belum dikonfigurasi.');
        }
        if (! $user->whatsapp_opt_in_at) {
            return DeliveryResult::skipped('Pengguna belum memberi persetujuan (opt-in) WhatsApp.');
        }
        $to = self::normalizeNumber($user->whatsapp_number);
        if ($to === null) {
            return DeliveryResult::skipped('Nomor WhatsApp pengguna tidak valid.');
        }

        $tpl = $c['templates'][$delivery->event_type] ?? null;
        if (! $tpl || empty($tpl['name'])) {
            return DeliveryResult::skipped('Tidak ada template WhatsApp yang disetujui untuk peristiwa ini.');
        }

        $payload = $delivery->payload ?? [];
        $params = [];
        foreach ($tpl['params'] as $key) {
            $value = (string) ($payload[$key] ?? '-');
            // Parameter template tidak boleh berisi baris baru/tab dan maks. panjang wajar.
            $params[] = ['type' => 'text', 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $value) ?? ''), 0, 200) ?: '-'];
        }

        $url = rtrim((string) $c['base_url'], '/').'/'.$c['api_version'].'/'.$c['phone_number_id'].'/messages';
        $body = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $tpl['name'],
                'language' => ['code' => $tpl['language'] ?? 'id'],
                'components' => $params ? [['type' => 'body', 'parameters' => $params]] : [],
            ],
        ];

        $start = microtime(true);
        try {
            $res = Http::withToken((string) $c['access_token'])->timeout((int) $c['timeout'])->acceptJson()->post($url, $body);
        } catch (ConnectionException $e) {
            $this->log->record('whatsapp', 'send', false, null, (int) ((microtime(true) - $start) * 1000), 'Koneksi gagal', ['delivery_id' => $delivery->id]);

            return DeliveryResult::failed('Koneksi ke WhatsApp API gagal.', retryable: true);
        }
        $ms = (int) ((microtime(true) - $start) * 1000);

        if ($res->successful() && ($id = $res->json('messages.0.id'))) {
            $this->log->record('whatsapp', 'send', true, $res->status(), $ms, null, ['delivery_id' => $delivery->id]);

            return DeliveryResult::sent((string) $id, ['http' => $res->status()]);
        }

        $code = (int) $res->json('error.code');
        $msg = (string) ($res->json('error.message') ?? 'HTTP '.$res->status());
        $this->log->record('whatsapp', 'send', false, $res->status(), $ms, mb_substr($msg, 0, 300), ['delivery_id' => $delivery->id, 'error_code' => $code]);

        $retryable = $res->status() === 429 || $res->status() >= 500 || in_array($code, [4, 17, 80007, 130429], true);

        return DeliveryResult::failed(
            'WhatsApp: '.mb_substr($msg, 0, 250),
            $retryable,
            ['http' => $res->status(), 'error_code' => $code],
            (int) $res->header('Retry-After') ?: null,
        );
    }
}
