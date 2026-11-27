<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Hanya satu foto odometer yang diminta (wajib, harus jernih — dicek di server). */
class CheckoutRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'odometer_photo.required' => 'Foto odometer wajib diunggah.',
        ];
    }
}
