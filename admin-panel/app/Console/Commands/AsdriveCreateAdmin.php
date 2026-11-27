<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat (atau mengatur ulang sandi) akun administrator dengan aman.
 * Sandi diminta lewat prompt tersembunyi; tidak pernah dari argumen atau berkas.
 */
class AsdriveCreateAdmin extends Command
{
    /** Nama lama (sebelum berganti nama menjadi ASDrive) tetap berlaku agar panduan lama tidak rusak. */
    protected $aliases = ['adidrive:buat-admin'];

    protected $signature = 'asdrive:buat-admin {--nama= : Nama lengkap} {--email= : Alamat email}';

    protected $description = 'Buat akun administrator (atau atur ulang sandi administrator yang sudah ada)';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Email administrator'))));

        $existing = User::where('email', $email)->first();
        if ($existing && ! $existing->isAdmin()) {
            $this->error('Email ini sudah dipakai oleh akun non-administrator. Gunakan email lain.');

            return self::FAILURE;
        }

        if ($existing) {
            $this->warn("Akun {$email} sudah ada. Melanjutkan akan MENGATUR ULANG kata sandinya.");
            if (! $this->confirm('Lanjutkan?', false)) {
                return self::SUCCESS;
            }
            $name = $existing->name;
        } else {
            $name = trim((string) ($this->option('nama') ?: $this->ask('Nama lengkap')));
        }

        $password = (string) $this->secret('Kata sandi (min. 12 karakter, huruf besar+kecil, angka, simbol)');
        $confirm = (string) $this->secret('Ulangi kata sandi');

        $v = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'string', 'min:3', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:150'],
                'password' => ['required', 'string', 'max:100', Password::min(12)->mixedCase()->numbers()->symbols(), 'confirmed'],
            ],
            [
                'password.min' => 'Kata sandi minimal 12 karakter.',
                'password.mixed' => 'Kata sandi harus memuat huruf besar dan kecil.',
                'password.numbers' => 'Kata sandi harus memuat angka.',
                'password.symbols' => 'Kata sandi harus memuat simbol.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            ],
        );

        if ($v->fails()) {
            foreach ($v->errors()->all() as $msg) {
                $this->error($msg);
            }

            return self::FAILURE;
        }

        $admin = $existing ?? new User(['name' => $name, 'email' => $email]);
        $admin->password = $password;
        $admin->role = UserRole::Admin;
        $admin->is_active = true;
        $admin->approval_status = User::APPROVAL_APPROVED;
        $admin->registered_via = 'admin';
        $admin->email_verified_at ??= now();
        $admin->approved_at ??= now();
        $admin->save();
        $admin->tokens()->delete();

        $this->info($existing ? "Kata sandi {$email} berhasil diatur ulang." : "Administrator {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
