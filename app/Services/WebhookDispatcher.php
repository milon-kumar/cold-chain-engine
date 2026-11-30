<?php

namespace App\Services;

use App\Jobs\SendWebhookJob;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;

class WebhookDispatcher
{
    public static function dispatch(string $eventType, array $data): void
    {
        $tenantId = app('tenant')->id;

        $endpoints = WebhookEndpoint::where('is_active', true)->get()
            ->filter(fn ($endpoint) => in_array($eventType, $endpoint->events ?? [], true));

        foreach ($endpoints as $endpoint) {
            $eventId = (string) Str::uuid();   // retry-তে এই id-ই থাকবে

            $delivery = WebhookDelivery::create([
                'webhook_endpoint_id' => $endpoint->id,
                'event_id'   => $eventId,
                'event_type' => $eventType,
                'payload'    => [
                    'id'         => $eventId,
                    'type'       => $eventType,
                    'created_at' => now()->toIso8601String(),
                    'data'       => $data,
                ],
                'status' => 'pending',
            ]);

            // transaction commit হওয়ার পরেই job queue-তে যাবে
            SendWebhookJob::dispatch($tenantId, $delivery->id)->afterCommit();
        }
    }
}