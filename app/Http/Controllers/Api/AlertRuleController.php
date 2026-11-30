<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreAlertRuleRequest;
use App\Http\Requests\UpdateAlertRuleRequest;
use App\Http\Resources\AlertResource;
use App\Models\AlertRule;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;

class AlertRuleController extends Controller
{
      public function index(): JsonResponse
    {
        $this->authorize('viewAny', AlertRule::class);
        $alerts = AlertRule::with('sensor:id,sensor_uid,name')->orderBy('id')->paginate(20);

        return ApiResponse::success(AlertResource::collection($alerts));
    }

    public function show(int $id): JsonResponse
    {
        $rule = AlertRule::with('sensor:id,sensor_uid,name')->findOrFail($id);
        $this->authorize('view', $rule);

        return ApiResponse::success(new AlertResource($rule));
    }

    public function store(StoreAlertRuleRequest $request): JsonResponse
    {
        $rule = AlertRule::create($request->validated());

        return ApiResponse::success(new AlertResource($rule), 'Alert rule created', 201);
    }

    public function update(UpdateAlertRuleRequest $request, int $id): JsonResponse
    {
        $rule = AlertRule::findOrFail($id);
        $rule->update($request->validated());

        return ApiResponse::success(new AlertResource($rule), 'Alert rule updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $rule = AlertRule::findOrFail($id);
        $this->authorize('delete', $rule);
        $rule->delete();

        return ApiResponse::success(null, 'Alert rule deleted');
    }
}
