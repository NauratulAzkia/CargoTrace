<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

// Public Authentication
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Protected Sanctum Endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    // External Weather Integration
    Route::get('/weather', [WeatherController::class, 'show'])->name('api.weather');

    // Shared Read Endpoints (Policy enforces customer ownership)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('api.shipments.index');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('api.shipments.show');
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index'])->name('api.shipments.tracking.index');
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])->name('api.shipments.exceptions.index');

    // Operator & Admin Mutation Endpoints
    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('api.shipments.store');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('api.shipments.update');
        Route::patch('/shipments/{shipment}', [ShipmentController::class, 'update']);

        Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'transitionStatus'])->name('api.shipments.status');
        Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('api.shipments.tracking.store');
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('api.shipments.exceptions.store');
        Route::patch('/exceptions/{exception}/status', [ExceptionController::class, 'updateStatus'])->name('api.exceptions.status');
    });

    // Admin-only Delete
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('api.shipments.destroy');
});
