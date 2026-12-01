<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreWebhookEndpointRequest;
use App\Http\Requests\UpdateWebhookEndpointRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\WebhookEndpoint;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class WebhookEndpointController extends Controller
{
     public function index(): JsonResponse
    {
        $webhookEndpoints = WebhookEndpoint::orderBy('id')->paginate(20);

        return ApiResponse::success(WebhookEndpointResource::collection($webhookEndpoints));
    }

    public function show(WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        $this->authorize('view', $webhookEndpoint);

        return ApiResponse::success(new WebhookEndpointResource($webhookEndpoint));
    }

    public function store(StoreWebhookEndpointRequest $request): JsonResponse
    {
        $secret = 'whsec_' . Str::random(40);

        $webhookEndpoint = WebhookEndpoint::create($request->validated() + ['secret' => $secret]);

        return ApiResponse::success(
            (new WebhookEndpointResource($webhookEndpoint))->withSecret(),
            'Webhook endpoint created',
            201
        );
    }

    public function update(UpdateWebhookEndpointRequest $request, WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        $webhookEndpoint->update($request->validated());

        return ApiResponse::success(new WebhookEndpointResource(($webhookEndpoint)), 'Webhook endpoint updated');
    }

    public function destroy(WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        $this->authorize('delete', $webhookEndpoint);
        $webhookEndpoint->delete();

        return ApiResponse::success(null, 'Webhook endpoint deleted');
    }
}
