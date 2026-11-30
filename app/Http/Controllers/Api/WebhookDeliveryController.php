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
    public function verify(Request $request)
    {
        $secret = 'whsec_LJIGzkuBbA99zYEitZBHwQsdPXflLUcM91d6X0fK';

        // curl-এর -d এর ভেতরের JSON হুবহু, এক অক্ষরও বদলাবেন না
        $body = <<<'JSON'
    {"id":"74293e47-8dea-4c09-b61e-86e97b0608d3","data":{"alert_id":1,"sensor_uid":"fridge-01","resolved_at":"2026-11-30T08:25:00+00:00","sensor_name":"Fridge 2 Update","current_value":7.8},"type":"alert.resolved","created_at":"2026-11-30T09:39:25+00:00"}
    JSON;

        // curl-এর x-signature header-এর মান
        $header = 'bf4ce46aee0e4957e1807b330af2621ce531e7c7a8827aa2a6b926ea32a04520';

        $computed = hash_hmac('sha256', $body, $secret);

        return response()->json([
            'match'           => hash_equals($computed, $header),
            'computed'        => $computed,
            'received'        => $header,
            'body_length'     => strlen($body),   // curl-এ content-length ছিল 251
        ]);
    }
}
