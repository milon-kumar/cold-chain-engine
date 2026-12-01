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
        $alerts = AlertRule::with('sensor:id,sensor_uid,name')->orderBy('id')->paginate(20);

        return ApiResponse::success(AlertResource::collection($alerts));
    }

    public function show(AlertRule $alertRule): JsonResponse
    {
        return ApiResponse::success(new AlertResource($alertRule));
    }

    public function store(StoreAlertRuleRequest $request): JsonResponse
    {
        $alertRule = AlertRule::create($request->validated());

        return ApiResponse::success(new AlertResource($alertRule), 'Alert rule created', 201);
    }

    public function update(UpdateAlertRuleRequest $request, AlertRule $alertRule): JsonResponse
    {
        $alertRule->update($request->validated());

        return ApiResponse::success(new AlertResource($alertRule), 'Alert rule updated');
    }

    public function destroy(AlertRule $alertRule): JsonResponse
    {
        $this->authorize('delete', $alertRule);
        $alertRule->delete();

        return ApiResponse::success(null, 'Alert rule deleted');
    }
}
