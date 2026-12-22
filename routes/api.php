<?php

use App\Http\Controllers\Api\V1\AccessRequestController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\LaunchExchangeController;
use App\Http\Controllers\Api\V1\OperatorController;
use App\Http\Controllers\Api\V1\PracticeController;
use App\Http\Controllers\Api\V1\PriceController;
use App\Http\Controllers\Api\V1\PublicAuthController;
use App\Http\Controllers\Api\V1\PublicSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('/launch/exchange', LaunchExchangeController::class)->middleware('throttle:30,1');
    Route::post('/public/register', [PublicAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/public/login', [PublicAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/webhooks/flutterwave', [PublicSubscriptionController::class, 'webhook'])->middleware('throttle:120,1');

    Route::middleware('hub.auth')->group(function () {
        Route::get('/access-requests', [AccessRequestController::class, 'index']);
        Route::post('/access-requests', [AccessRequestController::class, 'store'])->middleware('hub.role:student');
        Route::post('/access-requests/{accessRequest:public_id}/decision', ApprovalController::class)->middleware('hub.role:admin,school_admin,teacher');

        Route::get('/practice-sessions', [PracticeController::class, 'index'])->middleware('hub.role:student');
        Route::post('/practice-sessions', [PracticeController::class, 'store'])->middleware(['hub.role:student', 'throttle:10,1']);
        Route::get('/practice-sessions/{practiceSession:public_id}/questions', [PracticeController::class, 'questions'])->middleware('hub.role:student');
        Route::post('/practice-sessions/{practiceSession:public_id}/submit', [PracticeController::class, 'submit'])->middleware(['hub.role:student', 'throttle:30,1']);

        Route::get('/learners/{learner:public_id}/analytics', [AnalyticsController::class, 'show']);
        Route::post('/public/subscriptions/initialize', [PublicSubscriptionController::class, 'initialize'])->middleware(['hub.role:student', 'throttle:5,1']);
        Route::get('/operator/usage', OperatorController::class)->middleware('hub.role:auracle_admin');
        Route::post('/operator/prices', [PriceController::class, 'store'])->middleware('hub.role:auracle_admin');
    });
});
