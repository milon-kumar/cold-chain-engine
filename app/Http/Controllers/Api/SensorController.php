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
        $this->authorize('viewAny', Sensor::class);

        return ApiResponse::success(
            SensorResource::collection(Sensor::orderBy('id')->paginate(20))
        );
    }

    public function show(int $id): JsonResponse
    {
        $sensor = Sensor::findOrFail($id);
        $this->authorize('view', $sensor);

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

    public function update(UpdateSensorRequest $request, int $id): JsonResponse
    {
        $sensor = Sensor::findOrFail($id);
        $sensor->update($request->validated());

        return ApiResponse::success(
            new SensorResource($sensor), 
            'Sensor updated'
        );

    }

    public function destroy(int $id): JsonResponse
    {
        $sensor = Sensor::findOrFail($id);
        $this->authorize('delete', $sensor);
        $sensor->delete();

        return ApiResponse::success(null, 'Sensor deleted');
    }
}
