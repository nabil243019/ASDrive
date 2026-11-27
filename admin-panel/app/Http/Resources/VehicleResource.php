<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data kendaraan untuk teknisi. Sengaja TIDAK memuat data lokasi/posisi.
 *
 * @mixin \App\Models\Vehicle
 */
class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $live = $this->liveStatus();

        return [
            'id' => $this->id,
            'brand' => $this->brand,
            'model' => $this->model,
            'name' => $this->name,
            'license_plate' => $this->license_plate,
            'display_name' => $this->display_name,
            'year' => $this->year,
            'color' => $this->color,
            'seats' => $this->seats,
            'fuel_type' => $this->fuel_type,
            'description' => $this->description,
            'operational_status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'availability' => ['key' => $live['key'], 'label' => $live['label'], 'color' => $live['color']],
            // Dapat dipilih pada formulir peminjaman (jadwal tetap divalidasi server).
            'is_bookable' => $this->status->value === 'available',
        ];
    }
}
