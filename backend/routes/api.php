<?php

use App\Http\Controllers\Api\V1\AdminApiController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DoctorDiscoveryController;
use App\Http\Controllers\Api\V1\DoctorPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public auth endpoints (rate-limited)
    Route::middleware('throttle:15,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Public discovery endpoints
    Route::get('/doctors', [DoctorDiscoveryController::class, 'index']);
    Route::get('/doctors/{id}', [DoctorDiscoveryController::class, 'show']);
    Route::get('/doctors/{id}/reviews', [DoctorDiscoveryController::class, 'reviews']);
    Route::get('/doctors/{id}/availability', [DoctorDiscoveryController::class, 'availability']);
    Route::get('/specializations', [DoctorDiscoveryController::class, 'specializations']);
    Route::get('/clinics', [DoctorDiscoveryController::class, 'clinics']);
    Route::get('/articles', [DoctorDiscoveryController::class, 'articles']);

    // Authenticated endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);

        // Favorites & Notifications
        Route::get('/favorites', [DoctorDiscoveryController::class, 'favorites']);
        Route::post('/favorites/{doctorId}/toggle', [DoctorDiscoveryController::class, 'toggleFavorite']);
        Route::get('/notifications', [AppointmentController::class, 'notifications']);
        Route::post('/notifications/read-all', [AppointmentController::class, 'markAllNotificationsRead']);

        // Appointments
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::get('/appointments/{id}', [AppointmentController::class, 'show']);
        Route::post('/appointments/{id}/cancel', [AppointmentController::class, 'cancel']);
        Route::post('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule']);
        Route::post('/appointments/{id}/complete', [AppointmentController::class, 'complete']);
        Route::post('/appointments/{id}/review', [AppointmentController::class, 'review']);

        // Doctor Portal APIs
        Route::prefix('doctor')->middleware('role:doctor')->group(function () {
            Route::get('/dashboard', [DoctorPortalController::class, 'dashboard']);
            Route::get('/appointments', [DoctorPortalController::class, 'appointments']);
            Route::post('/appointments/{id}/accept', [DoctorPortalController::class, 'accept']);
            Route::post('/appointments/{id}/reject', [DoctorPortalController::class, 'reject']);
            Route::post('/appointments/{id}/no-show', [DoctorPortalController::class, 'noShow']);
            Route::get('/schedules', [DoctorPortalController::class, 'schedules']);
            Route::post('/schedules', [DoctorPortalController::class, 'storeSchedule']);
            Route::put('/schedules/{id}', [DoctorPortalController::class, 'updateSchedule']);
            Route::delete('/schedules/{id}', [DoctorPortalController::class, 'destroySchedule']);
            Route::post('/exceptions', [DoctorPortalController::class, 'storeException']);
            Route::get('/patients', [DoctorPortalController::class, 'patients']);
            Route::put('/profile', [DoctorPortalController::class, 'updateProfile']);
        });

        // Admin APIs
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('/dashboard', [AdminApiController::class, 'dashboard']);
            Route::get('/doctors', [AdminApiController::class, 'doctors']);
            Route::post('/doctors/{id}/approve', [AdminApiController::class, 'approveDoctor']);
            Route::post('/doctors/{id}/reject', [AdminApiController::class, 'rejectDoctor']);
            Route::get('/patients', [AdminApiController::class, 'patients']);
            Route::get('/appointments', [AdminApiController::class, 'appointments']);
            Route::get('/clinics', [AdminApiController::class, 'clinics']);
            Route::post('/clinics', [AdminApiController::class, 'storeClinic']);
            Route::put('/clinics/{id}', [AdminApiController::class, 'updateClinic']);
            Route::delete('/clinics/{id}', [AdminApiController::class, 'destroyClinic']);
            Route::get('/specializations', [AdminApiController::class, 'specializations']);
            Route::post('/specializations', [AdminApiController::class, 'storeSpecialization']);
            Route::put('/specializations/{id}', [AdminApiController::class, 'updateSpecialization']);
            Route::delete('/specializations/{id}', [AdminApiController::class, 'destroySpecialization']);
            Route::get('/reports', [AdminApiController::class, 'reports']);
        });
    });
});
