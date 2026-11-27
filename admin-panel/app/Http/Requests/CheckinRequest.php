<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Pengembalian: foto odometer (wajib, harus jernih) + isi QR pos satpam (wajib). */
class CheckinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maxKb = (int) config('asdrive.uploads.max_kb');
        $mimes = implode(',', config('asdrive.uploads.mimes'));

        return [
            'odometer_photo' => ['required', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'qr_token' => ['required', 'string', 'max:200'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'odometer_photo.required' => 'Foto odometer wajib diunggah.',
            'qr_token.required' => 'Pindai QR di pos satpam terlebih dahulu. Pengembalian tidak dapat dikirim tanpa QR.',
            'lat.between' => 'Koordinat lokasi tidak valid.',
            'lng.between' => 'Koordinat lokasi tidak valid.',
        ];
    }
}
