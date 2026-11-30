<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookDeliveryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'endpoint_id'   => $this->webhook_endpoint_id,
            'endpoint_url'  => $this->whenLoaded('endpoint', fn () => $this->endpoint->url),
            'event_id'      => $this->event_id,
            'event_type'    => $this->event_type,
            'status'        => $this->status,
            'response_code' => $this->response_code,
            'response_body' => $this->response_body,
            'attempt'       => $this->attempt,
            'next_retry_at' => $this->next_retry_at?->toIso8601String(),
            'created_at'    => $this->created_at?->toIso8601String(),
        ];
    }
}
