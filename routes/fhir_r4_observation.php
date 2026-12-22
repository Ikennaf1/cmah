<?php

use App\Http\Controllers\Api\Fhir\R4\ObservationController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {
    Route::get('/observation', [ObservationController::class, 'index']);

    Route::post('/observation', [ObservationController::class, 'store']);

    Route::get('/observation/{id}', [ObservationController::class, 'show'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');

    Route::put('/observation/{id}', [ObservationController::class, 'update'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');

    Route::delete('/observation/{id}', [ObservationController::class, 'destroy'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');
});
