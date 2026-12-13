<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FieldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'description'       => $this->description,
            'address'           => $this->address,
            'latitude'          => $this->latitude,
            'longitude'         => $this->longitude,
            'price_per_hour'    => $this->price_per_hour,               // بالقروش
            'price_per_hour_egp'=> $this->price_per_hour / 100,
            'slot_minutes'      => $this->slot_minutes,
            'status'            => $this->status,
            'distance_km'       => $this->when(isset($this->distance_km), fn () => round($this->distance_km, 2)),

            'area' => $this->whenLoaded('area', fn () => [
                'id'   => $this->area->id,
                'name' => $this->area->name,
                'city' => $this->area->relationLoaded('city') ? $this->area->city?->name : null,
            ]),

            'cover_photo'   => $this->whenLoaded('coverPhoto', fn () => $this->coverPhoto ? $this->photoArray($this->coverPhoto) : null),
            'photos'        => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => $this->photoArray($p))),
            'working_hours' => $this->whenLoaded('workingHours', fn () => $this->workingHours->map(fn ($h) => [
                'day_of_week' => $h->day_of_week,
                'open_time'   => substr($h->open_time, 0, 5),
                'close_time'  => substr($h->close_time, 0, 5),
            ])),
        ];
    }

    private function photoArray($photo): array
    {
        return [
            'id'            => $photo->id,
            'url'           => $photo->url,
            'thumbnail_url' => $photo->thumbnail_url,
            'is_cover'      => $photo->is_cover,
        ];
    }
}
