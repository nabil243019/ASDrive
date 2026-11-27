<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /** Teknisi hanya dapat melihat pesanannya sendiri; admin dapat melihat semua. */
    public function view(User $user, Booking $booking): bool
    {
        return $user->is_active && ($user->isAdmin() || $booking->user_id === $user->id);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function approve(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function reject(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /** Hanya peminjam yang mengambil/mengembalikan kendaraan. */
    public function checkout(User $user, Booking $booking): bool
    {
        return $user->is_active && $booking->user_id === $user->id;
    }

    public function checkin(User $user, Booking $booking): bool
    {
        return $this->checkout($user, $booking);
    }

    /** Hanya peminjam yang dapat mengganti tujuan saat peminjamannya berjalan. */
    public function changeDestination(User $user, Booking $booking): bool
    {
        return $user->is_active && $booking->user_id === $user->id;
    }
}
