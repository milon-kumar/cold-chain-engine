<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'sensor_id'       => $this->sensor_id,
            'sensor'          => new SensorResource($this->whenLoaded('sensor')),
            'alert_rule_id'   => $this->alert_rule_id,
            'triggered_value' => $this->triggered_value,
            'state'           => $this->resolved_at ? 'RESOLVED' : 'ALERTING',
            'started_at'      => $this->started_at?->toIso8601String(),
            'resolved_at'     => $this->resolved_at?->toIso8601String(),
        ];
    }
}
