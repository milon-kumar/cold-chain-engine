<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlertReportRequest;
use App\Http\Requests\SensorStatusRequest;
use App\Http\Requests\WebhookDeliveryReportRequest;
use Illuminate\Http\JsonResponse;
use App\Models\Alert;
use App\Models\Reading;
use App\Models\Sensor;
use App\Models\WebhookDelivery;
use App\Services\ApiResponse;
use App\Http\Resources\AlertResource;
use App\Http\Resources\WebhookDeliveryResource;
use App\Http\Resources\SensorStatusResource;

class ReportController extends Controller
{
    public function alerts(AlertReportRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query   = Alert::with(['sensor:id,sensor_uid,name']);

        if (!empty($filters['sensor_id'])) {
            $query->where('sensor_id', $filters['sensor_id']);
        }

        if (!empty($filters['state'])) {
            if ($filters['state'] === 'ALERTING') {
                $query->whereNull('resolved_at');
            } else {
                $query->whereNotNull('resolved_at');
            }
        }

        if (!empty($filters['from'])) {
            $query->where('started_at', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->where('started_at', '<=', $filters['to']);
        }

        $alerts = $query->orderBy('started_at', 'desc')
            ->paginate($filters['per_page'] ?? 20);

        return ApiResponse::success(AlertResource::collection($alerts));
    }

    public function sensorStatus(SensorStatusRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $sensors = Sensor::query()
            ->addSelect([
                'last_value' => Reading::select('value')
                    ->whereColumn('readings.sensor_id', 'sensors.id')
                    ->latest('recorded_at')
                    ->limit(1),
                'last_reading_at' => Reading::select('recorded_at')
                    ->whereColumn('readings.sensor_id', 'sensors.id')
                    ->latest('recorded_at')
                    ->limit(1),
            ]);

        if (! empty($filters['status'])) {
            switch ($filters['status']) {
                case 'online':
                    $sensors->where('is_offline', false)
                            ->whereNotNull('last_seen_at');
                    break;
                case 'offline':
                    $sensors->where('is_offline', true);
                    break;
                case 'no_data':
                    $sensors->whereNull('last_seen_at');
                    break;
            }
        }

        $sensors = $sensors->orderBy('id')
            ->paginate($filters['per_page'] ?? 20);

        return ApiResponse::success(SensorStatusResource::collection($sensors));
    }

    public function webhookDeliveries(WebhookDeliveryReportRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $query = WebhookDelivery::with(['endpoint:id,url'])
            ->select([
                'id',
                'webhook_endpoint_id',
                'event_id',
                'event_type',
                'status',
                'response_code',
                'response_body',
                'attempt',
                'next_retry_at',
                'created_at',
                'updated_at',
            ]);

        if (!empty($filters['endpoint_id'])) {
            $query->where('webhook_endpoint_id', $filters['endpoint_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        if (!empty($filters['from'])) {
            $query->where('created_at', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->where('created_at', '<=', $filters['to']);
        }

        $deliveries = $query->orderBy('id', 'desc')
            ->paginate($filters['per_page'] ?? 20);

        return ApiResponse::success(WebhookDeliveryResource::collection($deliveries));   
    }
}