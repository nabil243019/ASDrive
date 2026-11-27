<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AuditLogger;
use App\Services\Notifications\Channels\WhatsAppChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** Memperbarui kontak & preferensi notifikasi (termasuk persetujuan/opt-in WhatsApp). */
    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'phone' => ['sometimes', 'required', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'email_notifications' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        if (array_key_exists('whatsapp_number', $data)) {
            $normalized = WhatsAppChannel::normalizeNumber($data['whatsapp_number']);
            if ($data['whatsapp_number'] && ! $normalized) {
                throw ValidationException::withMessages(['whatsapp_number' => ['Nomor WhatsApp tidak valid. Contoh: 081234567890.']]);
            }
            $user->whatsapp_number = $normalized;
            if ($normalized === null) {
                $user->whatsapp_opt_in_at = null;
            }
        }

        if (array_key_exists('whatsapp_opt_in', $data) && $data['whatsapp_opt_in'] !== null) {
            if ($data['whatsapp_opt_in'] && ! $user->whatsapp_number) {
                throw ValidationException::withMessages(['whatsapp_opt_in' => ['Isi nomor WhatsApp terlebih dahulu.']]);
            }
            $user->whatsapp_opt_in_at = $data['whatsapp_opt_in'] ? ($user->whatsapp_opt_in_at ?? now()) : null;
        }

        foreach (['phone', 'email_notifications'] as $f) {
            if (array_key_exists($f, $data) && $data[$f] !== null) {
                $user->{$f} = $data[$f];
            }
        }

        $dirty = array_keys($user->getDirty());
        $user->save();
        $this->audit->log('profile.updated', $user, null, ['fields' => $dirty], $user);

        return new UserResource($user->refresh());
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'max:100', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Kata sandi saat ini salah.']]);
        }

        $user->password = $data['password'];
        $user->save();
        // Cabut token lain; sesi ini tetap berjalan.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        $this->audit->log('auth.password_changed', $user, null, ['channel' => 'api'], $user);

        return response()->json(['message' => 'Kata sandi berhasil diubah. Perangkat lain telah dikeluarkan.']);
    }
}
