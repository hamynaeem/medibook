<?php

use App\Http\Controllers\AdminWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminWebController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::post('/logout', [AdminWebController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [AdminWebController::class, 'dashboard'])->name('dashboard');
        Route::get('/doctors', [AdminWebController::class, 'doctors'])->name('doctors');
        Route::post('/doctors/{id}/approve', [AdminWebController::class, 'approveDoctor'])->name('doctors.approve');
        Route::post('/doctors/{id}/reject', [AdminWebController::class, 'rejectDoctor'])->name('doctors.reject');
        Route::post('/doctors/{id}/suspend', [AdminWebController::class, 'suspendDoctor'])->name('doctors.suspend');
        Route::get('/patients', [AdminWebController::class, 'patients'])->name('patients');
        Route::post('/patients/{id}/toggle', [AdminWebController::class, 'togglePatientStatus'])->name('patients.toggle');
        Route::get('/clinics', [AdminWebController::class, 'clinics'])->name('clinics');
        Route::post('/clinics', [AdminWebController::class, 'storeClinic'])->name('clinics.store');
        Route::delete('/clinics/{id}', [AdminWebController::class, 'deleteClinic'])->name('clinics.delete');
        Route::get('/specializations', [AdminWebController::class, 'specializations'])->name('specializations');
        Route::post('/specializations', [AdminWebController::class, 'storeSpecialization'])->name('specializations.store');
        Route::get('/appointments', [AdminWebController::class, 'appointments'])->name('appointments');
        Route::post('/appointments/{id}/cancel', [AdminWebController::class, 'cancelAppointment'])->name('appointments.cancel');
        Route::get('/settings', [AdminWebController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminWebController::class, 'saveSettings'])->name('settings.save');
    });
});
