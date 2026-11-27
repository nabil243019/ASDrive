<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Parameter data Kalender Jadwal: bulan yang tampil, tanggal yang dibuka (opsional), dan filter kendaraan. */
class CalendarDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'month.required' => 'Bulan kalender wajib diisi.',
            'month.date_format' => 'Format bulan tidak valid (gunakan TTTT-BB, contoh 2026-10).',
            'date.date_format' => 'Format tanggal tidak valid (gunakan TTTT-BB-HH, contoh 2026-10-29).',
            'vehicle_id.integer' => 'Kendaraan tidak valid.',
            'vehicle_id.exists' => 'Kendaraan yang dipilih tidak ditemukan.',
        ];
    }
}
