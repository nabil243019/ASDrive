<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Berisi email atau ID Karyawan (nama kolom tetap "email" agar aplikasi lama tetap bisa masuk).
            'email' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ];
    }
}
