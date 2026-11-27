<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VehiclePhoto;

class VehiclePhotoPolicy
{
    /** Foto hanya dapat dilihat admin dan peminjam pesanan terkait. */
    public function view(User $user, VehiclePhoto $photo): bool
    {
        return $user->is_active && ($user->isAdmin() || $photo->booking->user_id === $user->id);
    }
}
