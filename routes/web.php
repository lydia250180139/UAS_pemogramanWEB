<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentCostController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Sanitized Public Shipment Lookup
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->name('register.store');
});

// Authenticated Platform Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    // Role-Adaptive Dashboard (Admin / Operator / Customer)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifications (All Authenticated Users, scoped to own notifications)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Shipments (All roles can view index/show scoped by policy; Admin/Operator can create/update/track/exception; Admin can delete)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('role:admin,operator')
        ->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
        ->middleware('role:admin,operator')
        ->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('shipments.destroy');

    // Shipment Lifecycle, Tracking Events & Exceptions
    Route::post('/shipments/{shipment}/transition', [ShipmentController::class, 'transitionStatus'])
        ->middleware('role:admin,operator')
        ->name('shipments.transition');
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTrackingEvent'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])
        ->middleware('role:admin,operator')
        ->name('shipments.exceptions.store');

    // Shipment Costs & Multi-Currency Financial Overview
    Route::get('/shipment-costs', [ShipmentCostController::class, 'index'])->name('shipment-costs.index');
    Route::patch('/shipment-costs/{shipment}', [ShipmentCostController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('shipment-costs.update');

    // Exception & Customs Hold Console (Admin & Operator)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
    });

    // Administrator-Only Configuration & Master Data
    Route::middleware('role:admin')->group(function () {
        Route::resource('carriers', CarrierController::class)->except(['show', 'create']);
        Route::post('/locations/geocode', [LocationController::class, 'geocode'])->name('locations.geocode');
        Route::resource('locations', LocationController::class)->except(['show', 'create']);

        Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
        Route::patch('/admin/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');

        Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
        Route::get('/admin/settings', [SystemSettingController::class, 'index'])->name('admin.settings.index');
        Route::post('/admin/settings', [SystemSettingController::class, 'update'])->name('admin.settings.update');
    });
});
