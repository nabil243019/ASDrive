<?php

namespace App\Services\Notifications;

use App\Enums\DeliveryStatus;

/** Hasil satu percobaan pengiriman lewat suatu kanal. */
final class DeliveryResult
{
    /** @param  array<string, mixed>  $response */
    private function __construct(
        public readonly DeliveryStatus $status,
        public readonly ?string $reference = null,
        public readonly array $response = [],
        public readonly ?string $error = null,
        public readonly bool $retryable = false,
        public readonly ?int $retryAfterSeconds = null,
    ) {}

    /** Diterima penyedia (SMTP/FCM/WhatsApp). BELUM berarti sampai ke penerima. */
    public static function sent(?string $reference = null, array $response = []): self
    {
        return new self(DeliveryStatus::Sent, $reference, $response);
    }

    public static function skipped(string $reason, array $response = []): self
    {
        return new self(DeliveryStatus::Skipped, null, $response, $reason);
    }

    public static function failed(string $error, bool $retryable = false, array $response = [], ?int $retryAfter = null): self
    {
        return new self(DeliveryStatus::Failed, null, $response, $error, $retryable, $retryAfter);
    }
}
