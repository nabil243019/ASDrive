<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            // Email boleh kosong bila ID Karyawan diisi (masuk memakai ID Karyawan); salah satunya wajib ada.
            'email' => ['nullable', 'email', 'max:150', 'required_without:employee_id', Rule::unique('users', 'email')->ignore($user?->id)],
            // Admin menelepon peminjam saat alarm perjalanan berbunyi, jadi nomor karyawan wajib diisi.
            'phone' => [Rule::requiredIf(fn () => $this->input('role') === UserRole::Technician->value), 'nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-()]{7,}$/'],
            'employee_id' => ['nullable', 'string', 'max:40', 'not_regex:/@/', 'required_without:email', Rule::unique('users', 'employee_id')->ignore($user?->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(10)->letters()->numbers(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Isi email atau ID karyawan (salah satunya wajib) agar akun bisa dipakai masuk.',
            'employee_id.required_without' => 'Isi ID karyawan atau email (salah satunya wajib) agar akun bisa dipakai masuk.',
            'employee_id.not_regex' => 'ID karyawan tidak boleh memuat tanda @.',
        ];
    }
}
