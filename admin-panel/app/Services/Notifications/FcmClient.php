<?php

namespace App\Services\Notifications;

use App\Services\IntegrationLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Firebase Cloud Messaging HTTP v1.
 * Autentikasi: akun layanan (service account) -> JWT RS256 -> token akses OAuth2 (di-cache).
 * Kredensial dibaca dari berkas JSON di luar repositori (FCM_CREDENTIALS_PATH).
 */
class FcmClient
{
    public function __construct(private IntegrationLogger $log) {}

    public function isConfigured(): bool
    {
        return (bool) config('notifications.push.enabled')
            && $this->credentialsPath() !== null
            && $this->projectId() !== null;
    }

    /** @return array<string, mixed>|null */
    private function credentials(): ?array
    {
        $path = $this->credentialsPath();
        if ($path === null) {
            return null;
        }
        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) && isset($json['client_email'], $json['private_key']) ? $json : null;
    }

    private function credentialsPath(): ?string
    {
        $p = (string) config('notifications.push.credentials_path');

        return $p !== '' && is_file($p) && is_readable($p) ? $p : null;
    }

    public function projectId(): ?string
    {
        $id = (string) config('notifications.push.project_id');
        if ($id !== '') {
            return $id;
        }

        return $this->credentials()['project_id'] ?? null;
    }

    /** Token akses OAuth2 (di-cache hingga mendekati kedaluwarsa). */
    public function accessToken(): string
    {
        $creds = $this->credentials();
        if (! $creds) {
            throw new RuntimeException('Kredensial FCM tidak dapat dibaca.');
        }

        return Cache::remember('fcm.access_token.'.md5($creds['client_email']), now()->addMinutes(50), function () use ($creds) {
            $tokenUrl = (string) ($creds['token_uri'] ?? config('notifications.push.oauth_token_url'));
            $now = time();
            $jwt = $this->jwt([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $tokenUrl,
                'iat' => $now,
                'exp' => $now + 3600,
            ], $creds['private_key']);

            $start = microtime(true);
            $res = Http::asForm()->timeout((int) config('notifications.push.timeout'))->post($tokenUrl, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);
            $this->log->record('push', 'oauth_token', $res->successful(), $res->status(), (int) ((microtime(true) - $start) * 1000), $res->successful() ? null : mb_substr($res->body(), 0, 300));

            if (! $res->successful() || ! $res->json('access_token')) {
                throw new RuntimeException('Gagal mendapatkan token akses FCM (HTTP '.$res->status().').');
            }

            return (string) $res->json('access_token');
        });
    }

    /**
     * Kirim satu pesan ke satu token perangkat.
     *
     * @param  array<string, string>  $data
     * @return array{ok: bool, name?: string, http: int, error_code?: string, invalid_token?: bool, retryable?: bool, retry_after?: int, message?: string}
     */
    public function send(string $token, string $title, string $body, array $data = []): array
    {
        $url = str_replace('{project}', (string) $this->projectId(), (string) config('notifications.push.send_url'));

        $message = [
            'message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                // Nilai data FCM wajib bertipe string.
                'data' => array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $data),
                // Prioritas tertinggi + saluran "adrive_alerts_v2" (dibuat aplikasi: bunyi alarm keras, pop-up, tampil di layar
                // kunci). Nama bunyi = berkas res/raw/adrive_alarm.wav di aplikasi. tag = notifikasi lokal terjadwal di ponsel
                // dengan tag sama saling menggantikan (tidak dobel).
                'android' => array_filter([
                    'priority' => 'HIGH',
                    'notification' => array_filter([
                        'channel_id' => 'adrive_alerts_v2',
                        'sound' => 'adrive_alarm',
                        'notification_priority' => 'PRIORITY_MAX',
                        'visibility' => 'PUBLIC',
                        'default_vibrate_timings' => false,
                        'vibrate_timings' => ['0s', '0.8s', '0.3s', '0.8s', '0.3s', '1.2s'],
                        'tag' => isset($data['tag']) ? (string) $data['tag'] : null,
                    ]),
                ]),
            ],
        ];

        $start = microtime(true);
        try {
            $res = Http::withToken($this->accessToken())->timeout((int) config('notifications.push.timeout'))->acceptJson()->post($url, $message);
        } catch (ConnectionException $e) {
            $this->log->record('push', 'send', false, null, (int) ((microtime(true) - $start) * 1000), 'Koneksi: '.mb_substr($e->getMessage(), 0, 200));

            return ['ok' => false, 'http' => 0, 'retryable' => true, 'message' => 'Koneksi ke FCM gagal.'];
        }
        $ms = (int) ((microtime(true) - $start) * 1000);

        if ($res->successful()) {
            $this->log->record('push', 'send', true, $res->status(), $ms);

            return ['ok' => true, 'http' => $res->status(), 'name' => (string) $res->json('name')];
        }

        $status = (string) $res->json('error.status');
        $detail = collect((array) $res->json('error.details'))->pluck('errorCode')->filter()->first();
        $code = (string) ($detail ?: $status);
        // Token mati / salah: jangan dicoba ulang, tandai tidak valid.
        $invalid = in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND', 'SENDER_ID_MISMATCH'], true) || $res->status() === 404;
        $retryable = ! $invalid && ($res->status() === 429 || $res->status() >= 500);

        if ($res->status() === 401) {
            Cache::forget('fcm.access_token.'.md5((string) ($this->credentials()['client_email'] ?? '')));
            $retryable = true;
        }

        $this->log->record('push', 'send', false, $res->status(), $ms, $code ?: 'HTTP '.$res->status());

        return [
            'ok' => false,
            'http' => $res->status(),
            'error_code' => $code ?: null,
            'invalid_token' => $invalid,
            'retryable' => $retryable,
            'retry_after' => (int) $res->header('Retry-After') ?: null,
            'message' => (string) $res->json('error.message'),
        ];
    }

    /** @param  array<string, mixed>  $claims */
    private function jwt(array $claims, string $privateKey): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $body = $b64(json_encode($claims));
        $signature = '';
        if (! openssl_sign("$head.$body", $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT FCM (kunci privat tidak valid).');
        }

        return "$head.$body.".$b64($signature);
    }
}
