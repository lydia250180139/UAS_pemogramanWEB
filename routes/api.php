<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalIntegrationController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

// Authentication Endpoints
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Dashboard KPI & External Integrations
    Route::get('/dashboard/kpis', [ExternalIntegrationController::class, 'kpis']);
    Route::get('/external/geocode', [ExternalIntegrationController::class, 'geocode']);
    Route::get('/external/weather', [ExternalIntegrationController::class, 'weather']);
    Route::get('/external/exchange-rate', [ExternalIntegrationController::class, 'exchangeRate']);

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update'])->middleware('role:admin,operator');
    Route::patch('/shipments/{shipment}/status', [ShipmentController::class, 'transitionStatus'])->middleware('role:admin,operator');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->middleware('role:admin');

    // Tracking Events & Live GPS Telemetry
    Route::get('/shipments/{shipment}/tracking', [ShipmentController::class, 'tracking']);
    Route::get('/shipments/{shipment}/telemetry', [ShipmentController::class, 'telemetry']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTracking'])->middleware('role:admin,operator');

    // Exceptions (including CUSTOMS_HOLD)
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->middleware('role:admin,operator');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->middleware('role:admin,operator');

    // Carriers & Locations
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::post('/carriers', [CarrierController::class, 'store'])->middleware('role:admin');

    Route::get('/locations', [LocationController::class, 'index']);
    Route::post('/locations', [LocationController::class, 'store'])->middleware('role:admin');
});
