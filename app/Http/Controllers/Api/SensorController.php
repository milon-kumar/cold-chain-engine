<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreSensorRequest;
use App\Http\Requests\UpdateSensorRequest;
use App\Http\Resources\SensorResource;
use App\Models\Sensor;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;

class SensorController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(
            SensorResource::collection(Sensor::orderBy('id')->paginate(20))
        );
    }

    public function show(Sensor $sensor): JsonResponse
    {
        return ApiResponse::success(new SensorResource($sensor));
    }

    public function store(StoreSensorRequest $request): JsonResponse
    {
        $sensor = Sensor::create($request->validated());

        return ApiResponse::success(
            new SensorResource($sensor),
            'Sensor created',
            201
        );
    }

    public function update(UpdateSensorRequest $request, Sensor $sensor): JsonResponse
    {
        $sensor->update($request->validated());

        return ApiResponse::success(
            new SensorResource($sensor), 
            'Sensor updated'
        );
    }

    public function destroy(Sensor $sensor): JsonResponse
    {
        $sensor->delete();

        return ApiResponse::success(null, 'Sensor deleted');
    }
}
