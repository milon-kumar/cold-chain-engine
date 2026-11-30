<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookEndpointResource extends JsonResource
{

    public bool $withSecret = false;

    public function withSecret(): static
    {
        $this->withSecret = true;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'url'        => $this->url,
            'events'     => $this->events,
            'is_active'  => $this->is_active,
            'secret'     => $this->when($this->withSecret, $this->secret),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
