<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kesalahan aturan bisnis (jadwal bentrok, status tidak valid, dsb.).
 * Pesan selalu berbahasa Indonesia dan aman ditampilkan ke pengguna.
 */
class BookingException extends RuntimeException
{
    public function __construct(
        string $message,
        private string $errorCode = 'booking_error',
        private int $httpStatus = 422,
        private array $extra = [],
    ) {
        parent::__construct($message);
    }

    public static function conflict(string $message): self
    {
        return new self($message, 'schedule_conflict', 409);
    }

    public static function invalidState(string $message): self
    {
        return new self($message, 'invalid_state', 422);
    }

    /** Data tambahan untuk aplikasi (mis. jadwal pengembalian pada konfirmasi pengembalian lebih awal). */
    public function extra(): array
    {
        return $this->extra;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return $this->httpStatus;
    }
}
