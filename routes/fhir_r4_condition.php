<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Fhir\R4\ConditionController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {
    
    Route::get('/condition', [ConditionController::class, 'index']);
    Route::post('/condition', [ConditionController::class, 'store']);

    Route::get('/condition/{id}', [ConditionController::class, 'show']);
    Route::put('/condition/{id}', [ConditionController::class, 'update']);
    Route::delete('/condition/{id}', [ConditionController::class, 'destroy']);

    // Condition type-level history
    Route::get(
        '/Condition/_history',
        [ConditionController::class, 'typeHistory']
    );

    // Condition CRUD
    Route::get('/Condition', [ConditionController::class, 'index']);
    Route::post('/Condition', [ConditionController::class, 'store']);

    // Condition instance and version history
    Route::get(
        '/Condition/{id}/_history',
        [ConditionController::class, 'history']
    );

    Route::get(
        '/Condition/{id}/_history/{versionId}',
        [ConditionController::class, 'versionHistory']
    );

    // Condition resource operations
    Route::get('/Condition/{id}', [ConditionController::class, 'show']);
    Route::put('/Condition/{id}', [ConditionController::class, 'update']);
    Route::delete('/Condition/{id}', [ConditionController::class, 'destroy']);
    
});
