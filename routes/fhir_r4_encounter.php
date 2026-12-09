<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\EncounterController;

Route::prefix('fhir/r4')
    ->middleware('auth:sanctum')
    ->group(function () {
    
    Route::get('/encounter', [EncounterController::class, 'index']);
    Route::post('/encounter', [EncounterController::class, 'store']);
    Route::get('/encounter/{id}', [EncounterController::class, 'show']);
    Route::put('/encounter/{id}', [EncounterController::class, 'update']);
    Route::delete('/encounter/{id}', [EncounterController::class, 'destroy']);
    
});
