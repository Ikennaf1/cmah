<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\EncounterController;

Route::prefix('fhir/r4')
    ->middleware('auth:sanctum')
    ->group(function () {
    
    Route::get('/encounter', [EncounterController::class, 'index']);
    Route::post('/encounter', [EncounterController::class, 'store']);

    // Encounter system history
    Route::get('/encounter/_history', [
        EncounterController::class,
        'systemHistory'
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
