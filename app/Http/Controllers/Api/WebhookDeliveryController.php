<?php

namespace App\Http\Controllers\Api;

use App\Jobs\SendWebhookJob;
use App\Models\WebhookDelivery;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebhookDeliveryController extends Controller
{
    public function resend(int $id): JsonResponse
    {
        $delivery = WebhookDelivery::findOrFail($id);
        $this->authorize('resend', $delivery);

        $delivery->update(['status' => 'pending', 'attempt' => 0, 'next_retry_at' => null]);

        SendWebhookJob::dispatch(app('tenant')->id, $delivery->id);

        return ApiResponse::success(null, 'Webhook re-send queued', 202);
    }
}
