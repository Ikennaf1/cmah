<?php

use App\Http\Controllers\Api\V1\UserRegistrationController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/admin')
    ->middleware([
        'auth:sanctum',
        EnsureAccountIsActive::class,
        'role:admin|super-admin'
    ])
    ->group(function () {

        // Staff registrations
        Route::get('/registrations', [
            UserRegistrationController::class,
            'index',
        ]);

        Route::post('/registrations/{id}/approve', [
            UserRegistrationController::class,
            'approve',
        ]);

        Route::post('/registrations/{id}/reject', [
            UserRegistrationController::class,
            'reject',
        ]);

        // Staff management
        Route::get('/staff', [
            UserRegistrationController::class,
            'staff',
        ]);

        Route::put('/staff/{id}/role', [
            UserRegistrationController::class,
            'updateRole',
        ]);

        Route::post('/staff/{id}/deactivate', [
            UserRegistrationController::class,
            'deactivate',
        ]);

        Route::post('/staff/{id}/reactivate', [
            UserRegistrationController::class,
            'reactivate',
        ]);
    });
