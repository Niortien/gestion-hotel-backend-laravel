<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepenseController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------------
// Auth (public)
// ---------------------------------------------------------------------------
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('refresh', [AuthController::class, 'refresh']);
});

// ---------------------------------------------------------------------------
// Services (GET public, mutations auth)
// ---------------------------------------------------------------------------
Route::get('services', [ServiceController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('services', [ServiceController::class, 'store']);
    Route::patch('services/{id}', [ServiceController::class, 'update']);
    Route::delete('services/{id}', [ServiceController::class, 'destroy'])->middleware('role:admin');
});

// ---------------------------------------------------------------------------
// Depenses (GET public, mutations auth)
// ---------------------------------------------------------------------------
Route::get('depenses', [DepenseController::class, 'index']);
Route::get('depenses/{id}', [DepenseController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('depenses', [DepenseController::class, 'store']);
    Route::patch('depenses/{id}', [DepenseController::class, 'update']);
    Route::delete('depenses/{id}', [DepenseController::class, 'destroy'])->middleware('role:admin');
});

// ---------------------------------------------------------------------------
// Protected routes (JWT required)
// ---------------------------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {

    // Rooms
    Route::get('rooms', [RoomController::class, 'index']);
    Route::get('rooms/{id}', [RoomController::class, 'show']);
    Route::post('rooms', [RoomController::class, 'store']);
    Route::patch('rooms/{id}', [RoomController::class, 'update']);
    Route::patch('rooms/{id}/status', [RoomController::class, 'updateStatus']);
    Route::delete('rooms/{id}', [RoomController::class, 'destroy'])->middleware('role:admin');

    // Guests
    Route::get('guests', [GuestController::class, 'index']);
    Route::get('guests/{id}', [GuestController::class, 'show']);
    Route::post('guests', [GuestController::class, 'store']);
    Route::patch('guests/{id}', [GuestController::class, 'update']);
    Route::delete('guests/{id}', [GuestController::class, 'destroy'])->middleware('role:admin');

    // Reservations
    Route::get('reservations', [ReservationController::class, 'index']);
    Route::get('reservations/{id}', [ReservationController::class, 'show']);
    Route::post('reservations', [ReservationController::class, 'store']);
    Route::patch('reservations/{id}', [ReservationController::class, 'update']);
    Route::patch('reservations/{id}/status', [ReservationController::class, 'updateStatus']);
    Route::delete('reservations/{id}', [ReservationController::class, 'destroy'])->middleware('role:admin');

    // Dashboard
    Route::prefix('dashboard')->group(function () {
        Route::get('stats', [DashboardController::class, 'stats']);
        Route::get('alerts', [DashboardController::class, 'alerts']);
        Route::get('events', [DashboardController::class, 'events']);
        Route::get('revenue', [DashboardController::class, 'revenue']);
        Route::get('revenue-range', [DashboardController::class, 'revenueRange']);
        Route::get('resume', [DashboardController::class, 'resume']);
        Route::get('rapport-mensuel', [DashboardController::class, 'rapportMensuel']);
    });

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('receipt/{id}', [ReportController::class, 'receipt']);
        Route::get('invoice/{id}', [ReportController::class, 'invoice']);
        Route::get('stay/{id}', [ReportController::class, 'stay']);
    });
});
