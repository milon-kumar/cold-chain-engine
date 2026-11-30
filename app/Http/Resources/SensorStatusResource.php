<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class SensorStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->is_offline) {
            $status = 'offline';
        } elseif ($this->last_seen_at) {
            $status = 'online';
        } else {
            $status = 'no_data';
        }

        return [
            'id'                    => $this->id,
            'sensor_uid'            => $this->sensor_uid,
            'name'                  => $this->name,
            'location'              => $this->location,
            'unit'                  => $this->unit,
            'status'                => $status,
            'offline_after_minutes' => $this->offline_after_minutes,
            'last_seen_at'          => $this->last_seen_at?->toIso8601String(),
            'latest_reading'        => $this->last_reading_at === null ? null : [
                'value'       => (float) $this->last_value,
                'recorded_at' => Carbon::parse($this->last_reading_at)->toIso8601String(),
            ],
        ];
    }
}
