<?php

use App\Http\Controllers\Api\V1\UserRegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/admin/registrations')
    ->middleware(['auth:sanctum', 'role:admin|super-admin'])
    ->group(function () {
    Route::get(
        '/',
        [UserRegistrationController::class, 'index']
    );

    Route::post(
        '/{id}/approve',
        [UserRegistrationController::class, 'approve']
    );

    Route::post(
        '/{id}/reject',
        [UserRegistrationController::class, 'reject']
    );
});
