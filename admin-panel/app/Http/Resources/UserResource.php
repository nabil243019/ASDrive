<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'employee_id' => $this->employee_id,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'is_active' => $this->is_active,
            'approval_status' => $this->approval_status,
            'email_verified' => $this->email_verified_at !== null,
            'whatsapp_number' => $this->whatsapp_number,
            'whatsapp_opt_in' => $this->whatsapp_opt_in_at !== null,
            'email_notifications' => (bool) $this->email_notifications,
            'push_notifications' => true, // wajib aktif, tidak dapat dimatikan
        ];
    }
}
