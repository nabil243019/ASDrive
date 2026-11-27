<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Selalu tidak membocorkan apakah email terdaftar. Akun nonaktif tidak dikirimi email.
     */
    public function sendLink(string $email): void
    {
        $user = User::where('email', $email)->first();
        if (! $user || ! $user->is_active) {
            // Samakan waktu respons secara kasar agar tidak mudah dibedakan.
            usleep(random_int(80_000, 160_000));

            return;
        }

        $status = Password::sendResetLink(['email' => $email]);
        $this->audit->log('auth.password_reset_requested', $user, null, ['status' => $status], $user);
    }

    /** @return string Password::PASSWORD_RESET bila berhasil, selain itu kode kegagalan broker. */
    public function reset(string $email, string $token, string $password): string
    {
        return Password::reset(
            ['email' => $email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password],
            function (User $user, string $password) {
                if (! $user->is_active) {
                    return;
                }
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
                // Cabut seluruh sesi API lama: pemilik sah sandi baru, perangkat lain keluar.
                $user->tokens()->delete();
                $this->audit->log('auth.password_reset', $user, null, null, $user);
                event(new PasswordReset($user));
            },
        );
    }

    public static function message(string $status): string
    {
        return $status === Password::PASSWORD_RESET
            ? 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.'
            : 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.';
    }
}
