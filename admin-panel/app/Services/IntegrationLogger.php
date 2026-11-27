<?php

namespace App\Services;

use App\Models\IntegrationLog;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mencatat hasil panggilan ke layanan eksternal (email, push, WhatsApp).
 * Konteks disaring: kunci yang mengandung token/secret/password/key tidak pernah disimpan.
 */
class IntegrationLogger
{
    private const SENSITIVE = ['token', 'secret', 'password', 'authorization', 'api_key', 'apikey', 'key', 'credential'];

    /** @param  array<string, mixed>  $context */
    public function record(string $channel, string $operation, bool $ok, ?int $httpStatus = null, ?int $durationMs = null, ?string $message = null, array $context = []): void
    {
        $context = $this->redact($context);

        try {
            IntegrationLog::create([
                'channel' => $channel,
                'operation' => $operation,
                'status' => $ok ? 'ok' : 'error',
                'http_status' => $httpStatus,
                'duration_ms' => $durationMs,
                'message' => $message !== null ? mb_substr($message, 0, 500) : null,
                'context' => $context ?: null,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menulis integration_logs: '.$e->getMessage());
        }

        if (! $ok) {
            Log::warning("Integrasi {$channel}/{$operation} gagal", ['http_status' => $httpStatus, 'message' => $message] + $context);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function redact(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $lower = strtolower((string) $k);
            $sensitive = false;
            foreach (self::SENSITIVE as $needle) {
                if (str_contains($lower, $needle)) {
                    $sensitive = true;
                    break;
                }
            }
            $out[$k] = $sensitive ? '[DISEMBUNYIKAN]' : (is_array($v) ? $this->redact($v) : $v);
        }

        return $out;
    }
}
