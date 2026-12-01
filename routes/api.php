<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\AlertRuleController;
use App\Http\Controllers\Api\WebhookEndpointController;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\WebhookDeliveryController;
use App\Models\Sensor;
use App\Models\Alert;
use App\Models\WebhookDelivery;
use App\Models\AlertRule;
use App\Models\WebhookEndpoint;

Route::post('/readings', [ReadingController::class, 'store'])->middleware(['tenant.apikey', 'throttle:readings']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);


Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::prefix('reports')->group(function () {
        Route::get('/alerts', [ReportController::class, 'alerts'])
            ->can('viewAny', Alert::class);

        Route::get('/sensor-status', [ReportController::class, 'sensorStatus'])
            ->can('viewAny', Sensor::class);

        Route::get('/webhook-deliveries', [ReportController::class, 'webhookDeliveries'])
            ->can('viewAny', WebhookDelivery::class);
    });

    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('sensors', SensorController::class)
        ->middlewareFor(['index'], 'can:viewAny,' . Sensor::class)
        ->middlewareFor(['show'], 'can:view,sensor')
        ->middlewareFor(['store'], 'can:create,' . Sensor::class)
        ->middlewareFor(['update'], 'can:update,sensor')
        ->middlewareFor(['destroy'], 'can:delete,sensor');

    Route::apiResource('alert-rules', AlertRuleController::class)
        ->middlewareFor(['index'], 'can:viewAny,' . AlertRule::class)
        ->middlewareFor(['show'], 'can:view,alert_rule')
        ->middlewareFor(['store'], 'can:create,' . AlertRule::class)
        ->middlewareFor(['update'], 'can:update,alert_rule')
        ->middlewareFor(['destroy'], 'can:delete,alert_rule');

    Route::apiResource('webhook-endpoints', WebhookEndpointController::class)
        ->middlewareFor(['index'], 'can:viewAny,' . WebhookEndpoint::class)
        ->middlewareFor(['show'], 'can:view,webhook_endpoint')
        ->middlewareFor(['store'], 'can:create,' . WebhookEndpoint::class)
        ->middlewareFor(['update'], 'can:update,webhook_endpoint')
        ->middlewareFor(['destroy'], 'can:delete,webhook_endpoint');

    Route::post('/webhook-deliveries/{webhookDelivery}/resend', [WebhookDeliveryController::class, 'resend'])
        ->can('resend', 'webhookDelivery');

    Route::post('/hmacverify', [WebhookDeliveryController::class, 'verify']);
});
