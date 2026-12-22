<?php

use App\Http\Controllers\Api\Fhir\R4\PractitionerController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {

    Route::get('/practitioner', [PractitionerController::class, 'index']);

    Route::post('/practitioner', [PractitionerController::class, 'store']);

    Route::get('/practitioner/{id}', [PractitionerController::class, 'show'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');

    Route::put('/practitioner/{id}', [PractitionerController::class, 'update'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');

    Route::delete('/practitioner/{id}', [PractitionerController::class, 'destroy'])
        ->where('id', '[A-Za-z0-9\-.]{1,64}');
});
