<?php

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Waktu dikirim sebagai waktu dinding Asia/Jakarta ("Y-m-d H:i:s"), tanpa offset,
 * agar tampil konsisten di perangkat mana pun. Tanggal ambil dikirim sebagai "Y-m-d" (tanpa jam).
 * Tidak ada tanggal/jam kembali: peminjaman berakhir saat kendaraan dikembalikan (scan QR).
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fmt = fn ($d) => $d?->format('Y-m-d H:i:s');
        $user = $request->user();
        $isOwner = $user && $this->user_id === $user->id;
        $isAdmin = $user?->isAdmin() === true;
        $pickedUp = $this->relationLoaded('checkout') ? $this->checkout?->picked_up_at : null;

        return [
            'id' => $this->id,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'color' => $this->status->color()],
            'vehicle' => $this->whenLoaded('vehicle', fn () => new VehicleResource($this->vehicle)),
            'vehicle_name' => $this->vehicle_name_snapshot,
            'license_plate' => $this->plate_snapshot,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
                'employee_id' => $this->user->employee_id,
            ]),
            'pickup_date' => $this->pickup_date?->format('Y-m-d'),
            'picked_up_at' => $fmt($pickedUp),
            'start_location' => $this->start_location,
            'destination' => $this->destination,
            'start_lat' => $this->start_lat,
            'start_lng' => $this->start_lng,
            'dest_lat' => $this->dest_lat,
            'dest_lng' => $this->dest_lng,
            'round_trip' => (bool) $this->round_trip,
            'route_distance_km' => $this->route_distance_km,
            'total_distance_km' => $this->total_distance_km,
            'route_duration_min' => $this->route_duration_min,
            'route_polyline' => $this->when($request->attributes->get('with_route') === true, $this->route_polyline),
            'purpose' => $this->purpose,
            'notes' => $this->notes,
            'contact_phone' => $this->contact_phone,
            'approved_by' => $this->whenLoaded('approver', fn () => $this->approver?->name),
            'decided_at' => $fmt($this->decided_at),
            'rejection_reason' => $this->rejection_reason,
            'cancel_reason' => $this->cancel_reason,
            'finished_at' => $fmt($this->finished_at),
            // true = foto odometer dan jejak lokasi sudah dihapus oleh retensi; ringkasan tetap.
            'detail_purged' => $this->is_detail_purged,
            'can' => [
                'cancel' => ($isOwner || $isAdmin) && in_array($this->status, [BookingStatus::Pending, BookingStatus::Approved], true),
                'checkout' => $isOwner && $this->status === BookingStatus::Approved && $this->pickup_date !== null && ! $this->pickup_date->gt(today()),
                'checkin' => $isOwner && $this->status === BookingStatus::InUse,
                'change_destination' => $isOwner && $this->status === BookingStatus::InUse,
            ],
            'checkout' => ! ($this->relationLoaded('checkout') && $this->checkout) ? null : [
                'picked_up_at' => $fmt($this->checkout->picked_up_at),
                'odometer_start' => $this->checkout->odometer_start,
                'verified_at' => $fmt($this->checkout->verified_at),
            ],
            'checkin' => ! ($this->relationLoaded('checkin') && $this->checkin) ? null : [
                'returned_at' => $fmt($this->checkin->returned_at),
                'odometer_end' => $this->checkin->odometer_end,
                'distance_km' => $this->checkin->distance_km,
                // Bukti kendaraan sudah kembali di kantor: QR pos satpam terpindai.
                'qr_verified' => $this->checkin->qr_verified_at !== null,
                'qr_verified_at' => $fmt($this->checkin->qr_verified_at),
                'qr_location_ok' => $this->checkin->qr_location_ok,
                'qr_distance_m' => $this->checkin->qr_distance_m,
                'verified_at' => $fmt($this->checkin->verified_at),
            ],
            'destination_changes' => $this->whenLoaded('destinationChanges', fn () => $this->destinationChanges->map(fn ($c) => [
                'id' => $c->id,
                'from_place' => $c->from_place,
                'from_lat' => $c->from_lat,
                'from_lng' => $c->from_lng,
                'previous_destination' => $c->previous_destination,
                'new_destination' => $c->new_destination,
                'new_lat' => $c->new_lat,
                'new_lng' => $c->new_lng,
                'reason' => $c->reason,
                'route_distance_km' => $c->route_distance_km,
                'at' => $fmt($c->created_at),
            ])->values()),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'id' => $p->id,
                'type' => $p->type->value,
                'type_label' => $p->type->label(),
                'url' => route('api.photos.show', $p),
            ])->values()),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($h) => [
                'from' => $h->from_status?->label(),
                'to' => $h->to_status->label(),
                'note' => $h->note,
                'at' => $fmt($h->created_at),
            ])->values()),
            'created_at' => $fmt($this->created_at),
        ];
    }
}
