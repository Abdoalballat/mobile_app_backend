<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'date'            => $this->booking_date->toDateString(),
            'start_time'      => substr($this->start_time, 0, 5),
            'end_time'        => substr($this->end_time, 0, 5),
            'total_price'     => $this->total_price,                   // بالقروش
            'total_price_egp' => $this->total_price / 100,
            'status'          => $this->status,
            'expires_at'      => $this->expires_at?->toIso8601String(),
            'created_at'      => $this->created_at?->toIso8601String(),

            'field' => $this->whenLoaded('field', fn () => [
                'id'      => $this->field->id,
                'name'    => $this->field->name,
                'address' => $this->field->address,
                'cover'   => $this->field->relationLoaded('coverPhoto')
                    ? $this->field->coverPhoto?->thumbnail_url
                    : null,
            ]),

            // بيظهر في شاشة الأونر بس (بيتحمّل من listForOwner)
            'player' => $this->whenLoaded('player', fn () => [
                'id'    => $this->player->id,
                'name'  => $this->player->name,
                'phone' => $this->player->phone,
            ]),
        ];
    }
}
