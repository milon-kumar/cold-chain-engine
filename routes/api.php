<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\AlertRuleController;
use App\Http\Controllers\Api\WebhookEndpointController;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\WebhookDeliveryController;

Route::post('/readings', [ReadingController::class, 'store'])->middleware(['tenant.apikey', 'throttle:readings']);

Route::post('/login', [AuthController::class, 'login']);


Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('sensors', SensorController::class)->parameters(['sensors' => 'id']);
    Route::apiResource('alert-rules', AlertRuleController::class)->parameters(['alert-rules' => 'id']);
    Route::apiResource('webhook-endpoints', WebhookEndpointController::class)->parameters(['webhook-endpoints' => 'id']);

    Route::post('/webhook-deliveries/{id}/resend', [WebhookDeliveryController::class, 'resend']);

    Route::post('/hmacverify',[WebhookDeliveryController::class,'verify']);
});