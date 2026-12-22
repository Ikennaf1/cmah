<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\AppointmentController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {

    // Appointment history routes must come first.
    Route::get('/appointment/_history', [
        AppointmentController::class,
        'typeHistory'
    ]);

    Route::get('/appointment/{id}/_history', [
        AppointmentController::class,
        'history'
    ]);

    Route::get('/appointment/{id}/_history/{versionId}', [
        AppointmentController::class,
        'versionHistory'
    ]);

    // Appointment CRUD and search.
    Route::get('/appointment', [
        AppointmentController::class,
        'index'
    ]);

    Route::post('/appointment', [
        AppointmentController::class,
        'store'
    ]);

    Route::get('/appointment/{id}', [
        AppointmentController::class,
        'show'
    ]);

    Route::put('/appointment/{id}', [
        AppointmentController::class,
        'update'
    ]);

    Route::delete('/appointment/{id}', [
        AppointmentController::class,
        'destroy'
    ]);
});
