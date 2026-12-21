<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\PatientController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {

        // FHIR server capabilities
        Route::get('/metadata', [
            PatientController::class,
            'metadata',
        ]);

        // Patient search
        Route::get('/patient', [
            PatientController::class,
            'index',
        ]);

        // Create patient
        Route::post('/patient', [
            PatientController::class,
            'store',
        ]);

        // Read patient
        Route::get('/patient/{id}', [
            PatientController::class,
            'show',
        ]);

        // Update patient
        Route::put('/patient/{id}', [
            PatientController::class,
            'update',
        ]);

        // Delete patient
        Route::delete('/patient/{id}', [
            PatientController::class,
            'destroy',
        ]);
    });
