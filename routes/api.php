<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectStatsController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/stats/overview', [StatsController::class, 'overview']);
    Route::get('/stats/activity', [StatsController::class, 'activity']);
    Route::get('/projects/stats', [ProjectStatsController::class, 'index']);
    Route::get('/activities', [ActivityController::class, 'index']);
});
