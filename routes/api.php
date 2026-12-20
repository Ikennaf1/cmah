<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1/auth')->group(function () {

    // Test route
    Route::get('/test', function () {
        return response()->json([
            'message' => 'API is working'
        ]);
    });

    // Guest routes
    // Route::middleware('guest')->group(function () {
    Route::group([], function () {

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');

        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:3,1');

        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1');

    });

    // Email verification link
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {

        // Account
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        Route::get('/me', [AuthController::class, 'me']);

        // Profile
        Route::put('/profile', [AuthController::class, 'updateProfile']);

        // Password
        Route::put('/change-password', [AuthController::class, 'changePassword']);

        // Email verification
        Route::post('/email/resend', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:3,1');

        // Token management
        Route::get('/tokens', [AuthController::class, 'tokens']);
        Route::delete('/tokens/{id}', [AuthController::class, 'revokeToken']);

    });

});

require __DIR__.'/roles_and_approvals.php';

require __DIR__.'/fhir_r4_patient.php';
require __DIR__.'/fhir_r4_practitioner.php';
require __DIR__.'/fhir_r4_observation.php';
require __DIR__.'/fhir_r4_encounter.php';
require __DIR__.'/fhir_r4_condition.php';
require __DIR__.'/fhir_r4_appointment.php';
require __DIR__.'/fhir_r4_medication_request.php';
require __DIR__.'/fhir_roles_permissions_assign_revoke.php';
