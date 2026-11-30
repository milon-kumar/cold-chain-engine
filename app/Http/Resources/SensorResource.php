<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SensorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'sensor_uid'            => $this->sensor_uid,
            'name'                  => $this->name,
            'location'              => $this->location,
            'unit'                  => $this->unit,
            'offline_after_minutes' => $this->offline_after_minutes,
            'is_offline'            => $this->is_offline,
            'last_seen_at'          => $this->last_seen_at?->toIso8601String(),
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
