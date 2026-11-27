<?php

namespace App\Http\Requests\Admin;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** Nomor polisi dirapikan lebih dulu agar pemeriksaan unik akurat ("b1234xyz" = "B 1234 XYZ"). */
    protected function prepareForValidation(): void
    {
        if ($this->has('license_plate')) {
            $this->merge(['license_plate' => Vehicle::normalizePlate($this->input('license_plate'))]);
        }
    }

    public function rules(): array
    {
        /** @var Vehicle|null $vehicle */
        $vehicle = $this->route('vehicle');

        return [
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:80'],
            'license_plate' => [
                'required', 'string', 'max:20',
                'regex:/^[A-Z]{1,2} \d{1,4}( [A-Z]{1,3})?$/',
                Rule::unique('vehicles', 'license_plate')->ignore($vehicle?->id),
            ],
            'year' => ['nullable', 'integer', 'between:1990,'.((int) date('Y') + 1)],
            'color' => ['nullable', 'string', 'max:40'],
            'seats' => ['nullable', 'integer', 'between:1,60'],
            'fuel_type' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'license_plate.regex' => 'Format nomor polisi tidak valid. Contoh: B 1234 XYZ.',
            'license_plate.unique' => 'Nomor polisi ini sudah terdaftar pada kendaraan lain.',
        ];
    }
}
