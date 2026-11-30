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
        $this->authorize('viewAny', WebhookEndpoint::class);
        $webhookEndpoints = WebhookEndpoint::orderBy('id')->paginate(20);

        return ApiResponse::success(WebhookEndpointResource::collection($webhookEndpoints));
    }

    public function show(int $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::findOrFail($id);
        $this->authorize('view', $endpoint);

        return ApiResponse::success(new WebhookEndpointResource($endpoint));
    }

    public function store(StoreWebhookEndpointRequest $request): JsonResponse
    {
        $secret = 'whsec_' . Str::random(40);

        $endpoint = WebhookEndpoint::create($request->validated() + ['secret' => $secret]);

        return ApiResponse::success(
            (new WebhookEndpointResource($endpoint))->withSecret(),
            'Webhook endpoint created',
            201
        );
    }

    public function update(UpdateWebhookEndpointRequest $request, int $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::findOrFail($id);
        $endpoint->update($request->validated());

        return ApiResponse::success(new WebhookEndpointResource(($endpoint)), 'Webhook endpoint updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::findOrFail($id);
        $this->authorize('delete', $endpoint);
        $endpoint->delete();

        return ApiResponse::success(null, 'Webhook endpoint deleted');
    }
}
