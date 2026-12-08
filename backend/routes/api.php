<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SensorDataController;
use App\Http\Middleware\AuthenticateDevice;

Route::prefix('sensor-data')->group(function () {

    Route::post('/', [
        SensorDataController::class,
        'store',
    ])
        ->middleware([
            AuthenticateDevice::class,
            'throttle:10,1',
        ]);

    Route::get('/latest', [
        SensorDataController::class,
        'latest',
    ]);

    Route::get('/history', [
        SensorDataController::class,
        'history',
    ]);

    Route::get('/chart', [
        SensorDataController::class,
        'chart',
    ]);

    Route::get('/summary', [
        SensorDataController::class,
        'summary',
    ]);
});

Route::get('/system/status', [
    SensorDataController::class,
    'status',
]);

Route::get('/locations', [
    SensorDataController::class,
    'locations',
]);

