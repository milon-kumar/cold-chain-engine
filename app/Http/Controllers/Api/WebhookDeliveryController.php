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
    public function resend(WebhookDelivery $webhookDelivery): JsonResponse
    {

        $webhookDelivery->update(['status' => 'pending', 'attempt' => 0, 'next_retry_at' => null]);

        SendWebhookJob::dispatch(app('tenant')->id, $webhookDelivery->id);

        return ApiResponse::success(null, 'Webhook re-send queued', 202);
    }
}
