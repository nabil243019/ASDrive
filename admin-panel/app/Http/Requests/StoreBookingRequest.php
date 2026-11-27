<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dipakai oleh API (teknisi) dan dasbor admin. Perhatikan: user_id, status,
 * dan approved_by sengaja TIDAK ada di sini sehingga tidak dapat dimanipulasi.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $fromApp = $this->is('api/*', 'app/api/*');

        return [
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            // Hanya tanggal ambil (tanpa jam). Tidak ada tanggal kembali: kendaraan terpakai sampai dikembalikan.
            'pickup_date' => ['required', 'date_format:Y-m-d'],
            'destination' => ['required', 'string', 'max:200'],
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            // Titik awal TETAP di kantor (diisi server dari Pengaturan Aplikasi); klien tidak mengirimnya.
            // Dari aplikasi, tujuan WAJIB dipilih dari peta (koordinat); bukan diketik manual.
            'dest_lat' => [$fromApp ? 'required' : 'nullable', 'numeric', 'between:-90,90'],
            'dest_lng' => [$fromApp ? 'required' : 'nullable', 'numeric', 'between:-180,180'],
            'round_trip' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Kendaraan yang dipilih tidak terdaftar. Hubungi administrator untuk mendaftarkannya.',
            'dest_lat.required' => 'Tujuan wajib dipilih dari peta atau hasil pencarian.',
            'pickup_date.required' => 'Tanggal ambil wajib diisi.',
            'pickup_date.date_format' => 'Format tanggal ambil tidak valid (gunakan TTTT-BB-HH).',
        ];
    }
}
