<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\MedicationRequestController;

Route::prefix('fhir/r4/medication-request')
    ->middleware('auth:sanctum')
    ->group(function () {

    Route::get('/_history', [MedicationRequestController::class, 'typeHistory']);
    Route::get('/{id}/_history', [MedicationRequestController::class, 'history']);
    Route::get('/{id}/_history/{versionId}', [MedicationRequestController::class, 'versionHistory']);

    Route::post('/', [MedicationRequestController::class, 'store']);
    Route::get('/{id}', [MedicationRequestController::class, 'show']);
    Route::put('/{id}', [MedicationRequestController::class, 'update']);
    Route::delete('/{id}', [MedicationRequestController::class, 'destroy']);
});
