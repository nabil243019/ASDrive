<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pendaftaran token perangkat untuk push notification (FCM). */
class DeviceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:4096'],
            'platform' => ['nullable', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        // Satu token milik satu pengguna: bila perangkat berganti akun, token dipindahkan.
        $device = DeviceToken::updateOrCreate(
            ['token_hash' => DeviceToken::hash($data['token'])],
            [
                'user_id' => $request->user()->id,
                'token' => $data['token'],
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'last_seen_at' => now(),
                'revoked_at' => null,
            ],
        );

        return response()->json(['message' => 'Perangkat terdaftar untuk notifikasi push.', 'id' => $device->id], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:4096']]);

        DeviceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token_hash', DeviceToken::hash($data['token']))
            ->update(['revoked_at' => now()]);

        return response()->json(['message' => 'Perangkat dilepas dari notifikasi push.']);
    }
}
