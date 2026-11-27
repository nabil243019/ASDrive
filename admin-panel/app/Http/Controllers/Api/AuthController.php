<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PasswordResetService;
use Illuminate\Support\Facades\Password;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::findForLogin($request->string('email')->toString());

        // Pesan sama untuk email/ID salah / sandi salah agar tidak membocorkan akun yang ada.
        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['email' => ['Email/ID Karyawan atau kata sandi salah.']]);
        }

        if ($block = $user->loginBlock()) {
            return response()->json(['message' => $block['message'], 'code' => $block['code'], 'email' => $user->email], 403);
        }

        $minutes = config('sanctum.expiration');
        $expiresAt = $minutes ? now()->addMinutes((int) $minutes) : null;
        $token = $user->createToken($request->input('device_name', 'android'), ['*'], $expiresAt);

        $this->audit->log('auth.login', $user, null, ['channel' => 'api'], $user);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
            'user' => new UserResource($user),
        ]);
    }

    /** Informasi publik untuk layar masuk aplikasi. Akun hanya dibuat oleh administrator (tidak ada pendaftaran mandiri). */
    public function config(): JsonResponse
    {
        return response()->json([
            'registration_enabled' => false,
            'company' => config('asdrive.company'),
        ]);
    }

    /** Respons selalu sama (anti-enumerasi akun). */
    public function forgotPassword(Request $request, PasswordResetService $service): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $service->sendLink($data['email']);

        return response()->json(['message' => 'Jika email terdaftar dan akunnya aktif, tautan untuk mengatur ulang kata sandi telah dikirim. Periksa kotak masuk Anda.']);
    }

    public function resetPassword(Request $request, PasswordResetService $service): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'token' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:100', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers(), 'confirmed'],
        ]);

        $status = $service->reset($data['email'], $data['token'], $data['password']);
        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => PasswordResetService::message($status), 'errors' => ['token' => [PasswordResetService::message($status)]]], 422);
        }

        return response()->json(['message' => PasswordResetService::message($status)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        $this->audit->log('auth.logout', $request->user(), null, ['channel' => 'api'], $request->user());

        return response()->json(['message' => 'Anda telah keluar.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
