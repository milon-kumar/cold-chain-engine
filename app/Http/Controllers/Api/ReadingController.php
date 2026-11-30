<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreReadingRequest;
use App\Jobs\ProcessSensorReadingJob;
use App\Services\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class ReadingController extends Controller
{
    public function store(StoreReadingRequest $request): JsonResponse
    {
        $data = $request->validated();

        ProcessSensorReadingJob::dispatch(
            app('tenant')->id,
            $data['sensor_id'],
            (float) $data['value'],
            Carbon::parse($data['timestamp'])->utc()->toIso8601String(),
        );

        return ApiResponse::success(null, 'Reading accepted', 202);
    }
}
