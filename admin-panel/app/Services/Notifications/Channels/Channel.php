<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\DeliveryResult;

interface Channel
{
    /** Apakah kanal ini sudah dikonfigurasi di server (kredensial/aktif)? */
    public function isConfigured(): bool;

    /** Penjelasan singkat bila belum dikonfigurasi. */
    public function configurationHint(): string;

    public function send(NotificationDelivery $delivery, User $user): DeliveryResult;
}
