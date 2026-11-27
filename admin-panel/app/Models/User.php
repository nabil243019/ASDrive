<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    /**
     * "role" dan "is_active" sengaja TIDAK boleh diisi dari permintaan pengguna;
     * hanya controller administrator yang menetapkannya secara eksplisit.
     */
    protected $fillable = ['name', 'email', 'phone', 'employee_id', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'role' => UserRole::class,
            'whatsapp_opt_in_at' => 'datetime',
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
        ];
    }

    /** Email reset kata sandi memakai templat sendiri (Bahasa Indonesia) dan tautan ke halaman web. */
    public function sendPasswordResetNotification($token): void
    {
        $link = url(route('password.reset', ['token' => $token, 'email' => $this->email], false));
        $minutes = (int) config('auth.passwords.users.expire', 60);

        try {
            \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\PasswordResetMail($this->name, $link, $minutes));
        } catch (\Throwable $e) {
            // Jangan bocorkan kegagalan ke pemohon (anti-enumerasi); catat untuk administrator.
            app(\App\Services\IntegrationLogger::class)->record('email', 'password_reset', false, null, null, mb_substr($e->getMessage(), 0, 300), ['user_id' => $this->id]);
        }
    }

    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    public function isPendingApproval(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    /**
     * Cari akun dari isian "Email atau ID Karyawan" di layar masuk.
     * Email selalu memuat "@", ID Karyawan tidak boleh memuatnya, jadi keduanya tidak pernah ambigu.
     */
    public static function findForLogin(string $identifier): ?self
    {
        $id = trim($identifier);
        if ($id === '') {
            return null;
        }

        return str_contains($id, '@')
            ? static::query()->where('email', $id)->first()
            : static::query()->where('employee_id', $id)->first();
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Alasan akun belum boleh masuk (urutan: sandi benar lebih dulu diperiksa pemanggil).
     *
     * @return array{code: string, message: string}|null
     */
    public function loginBlock(): ?array
    {
        if ($this->approval_status === self::APPROVAL_REJECTED) {
            return ['code' => 'account_rejected', 'message' => 'Pendaftaran Anda ditolak'.($this->rejection_reason ? ': '.$this->rejection_reason : '.').' Hubungi administrator.'];
        }
        if (! $this->is_active) {
            return ['code' => 'account_inactive', 'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.'];
        }
        if ($this->approval_status === self::APPROVAL_PENDING) {
            return ['code' => 'pending_approval', 'message' => 'Akun Anda menunggu persetujuan administrator. Anda akan menerima email setelah disetujui.'];
        }

        return null;
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', self::APPROVAL_PENDING);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isTechnician(): bool
    {
        return $this->role === UserRole::Technician;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', UserRole::Admin->value);
    }

    public function scopeTechnicians($query)
    {
        return $query->where('role', UserRole::Technician->value);
    }
}
