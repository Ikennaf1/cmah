<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\EncounterController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {
    
    Route::get('/encounter', [EncounterController::class, 'index']);
    Route::post('/encounter', [EncounterController::class, 'store']);

    // Encounter system history
    Route::get('/encounter/_history', [
        EncounterController::class,
        'typeHistory'
    ]);

    Route::get('/encounter/{id}', [EncounterController::class, 'show']);
    Route::put('/encounter/{id}', [EncounterController::class, 'update']);
    Route::delete('/encounter/{id}', [EncounterController::class, 'destroy']);

    // Encounter instance history
    Route::get('/encounter/{id}/_history', [
        EncounterController::class,
        'history'
    ]);

    // Encounter version read (vread)
    Route::get('/encounter/{id}/_history/{versionId}', [
        EncounterController::class,
        'versionHistory'
    ]);
    
});
