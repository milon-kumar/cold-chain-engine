<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\SensorResource;

class AlertRuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'sensor_id'        => $this->sensor_id,
            'sensor'           => new SensorResource($this->whenLoaded('sensor')),
            'condition'        => $this->condition,
            'threshold'        => $this->threshold,
            'duration_minutes' => $this->duration_minutes,
            'current_state'    => $this->current_state,
            'breach_started_at'=> $this->breach_started_at?->toIso8601String(),
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}
