<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreAlertRuleRequest;
use App\Http\Requests\UpdateAlertRuleRequest;
use App\Models\AlertRule;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;

class AlertRuleController extends Controller
{
      public function index(): JsonResponse
    {
        $this->authorize('viewAny', AlertRule::class);

        return ApiResponse::success(AlertRule::with('sensor:id,sensor_uid,name')->orderBy('id')->paginate(20));
    }

    public function show(int $id): JsonResponse
    {
        $rule = AlertRule::with('sensor:id,sensor_uid,name')->findOrFail($id);
        $this->authorize('view', $rule);

        return ApiResponse::success($rule);
    }

    public function store(StoreAlertRuleRequest $request): JsonResponse
    {
        $rule = AlertRule::create($request->validated());

        return ApiResponse::success($rule, 'Alert rule created', 201);
    }

    public function update(UpdateAlertRuleRequest $request, int $id): JsonResponse
    {
        $rule = AlertRule::findOrFail($id);
        $rule->update($request->validated());

        return ApiResponse::success($rule, 'Alert rule updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $rule = AlertRule::findOrFail($id);
        $this->authorize('delete', $rule);
        $rule->delete();

        return ApiResponse::success(null, 'Alert rule deleted');
    }
}
