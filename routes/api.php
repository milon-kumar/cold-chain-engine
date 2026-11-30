<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\AlertRuleController;
use App\Http\Controllers\Api\WebhookEndpointController;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\WebhookDeliveryController;

Route::post('/readings', [ReadingController::class, 'store'])->middleware(['tenant.apikey', 'throttle:readings']);

Route::post('/login', [AuthController::class, 'login']);


Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::prefix('reports')->group(function () {
        Route::get('/alerts', [ReportController::class, 'alerts']);
        Route::get('/sensor-status', [ReportController::class, 'sensorStatus']);
        Route::get('/webhook-deliveries', [ReportController::class, 'webhookDeliveries']);
    });

    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('sensors', SensorController::class)->parameters(['sensors' => 'id']);
    Route::apiResource('alert-rules', AlertRuleController::class)->parameters(['alert-rules' => 'id']);
    Route::apiResource('webhook-endpoints', WebhookEndpointController::class)->parameters(['webhook-endpoints' => 'id']);

    Route::post('/webhook-deliveries/{id}/resend', [WebhookDeliveryController::class, 'resend']);

    Route::post('/hmacverify',[WebhookDeliveryController::class,'verify']);
});