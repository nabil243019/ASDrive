<?php

namespace App\Services\WebPush;

use App\Models\PushSubscription;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Mengirim Web Push ke peramban yang berlangganan. Kunci VAPID dibuat otomatis dan tersimpan terenkripsi. */
class WebPushClient
{
    public function publicKey(): string
    {
        return WebPushCrypto::b64uEncode($this->keys()['public']);
    }

    /** @return array{private: string, public: string} */
    private function keys(): array
    {
        $enc = Settings::all()['webpush.vapid_private'] ?? null;
        $pub = Settings::all()['webpush.vapid_public'] ?? null;
        if ($enc && $pub) {
            try {
                return ['private' => WebPushCrypto::b64uDecode(Crypt::decryptString($enc)), 'public' => WebPushCrypto::b64uDecode($pub)];
            } catch (Throwable) {
                // APP_KEY berubah: buat ulang; langganan lama harus diperbarui peramban.
            }
        }

        $pair = WebPushCrypto::generateKeyPair();
        Settings::set('webpush.vapid_private', Crypt::encryptString(WebPushCrypto::b64uEncode($pair['private'])));
        Settings::set('webpush.vapid_public', WebPushCrypto::b64uEncode($pair['public']));

        return $pair;
    }

    /**
     * @param  array<string, mixed>  $payload  {title, body, url, tag}
     * @return array{ok: bool, http: int, gone: bool, retryable: bool, message: string}
     */
    public function send(PushSubscription $sub, array $payload): array
    {
        try {
            $body = WebPushCrypto::encrypt(
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                WebPushCrypto::b64uDecode($sub->p256dh),
                WebPushCrypto::b64uDecode($sub->auth),
            );
            $keys = $this->keys();
            $parts = parse_url($sub->endpoint);
            $aud = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');
            $subject = 'mailto:'.(config('mail.from.address') ?: 'admin@example.com');
            $jwt = WebPushCrypto::vapidJwt($aud, $subject, $keys['private'], $keys['public']);

            $res = Http::timeout(10)->withHeaders([
                'Authorization' => 'vapid t='.$jwt.', k='.WebPushCrypto::b64uEncode($keys['public']),
                'Content-Encoding' => 'aes128gcm',
                'TTL' => '3600',
                'Urgency' => 'high',
            ])->withBody($body, 'application/octet-stream')->post($sub->endpoint);
        } catch (Throwable $e) {
            return ['ok' => false, 'http' => 0, 'gone' => false, 'retryable' => true, 'message' => mb_substr($e->getMessage(), 0, 200)];
        }

        $code = $res->status();

        return [
            'ok' => $code >= 200 && $code < 300,
            'http' => $code,
            'gone' => in_array($code, [404, 410], true),
            'retryable' => $code === 429 || $code >= 500,
            'message' => $code >= 300 ? 'Layanan push menjawab '.$code : 'diterima',
        ];
    }
}
