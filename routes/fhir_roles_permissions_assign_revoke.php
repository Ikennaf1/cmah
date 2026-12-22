<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\Fhir\R4\FhirPractitionerPatientController;
use App\Http\Middleware\EnsureAccountIsActive;

Route::prefix('v1/fhir/r4')
    ->middleware(['auth:sanctum', EnsureAccountIsActive::class])
    ->group(function () {

    // Existing FHIR routes...

    // Practitioner–Patient assignment management
    Route::post(
        '/practitioner/{practitionerId}/patient/{patientId}/$assign',
        [FhirPractitionerPatientController::class, 'assign']
    )->where([
        'practitionerId' => '[A-Za-z0-9\-.]{1,64}',
        'patientId' => '[A-Za-z0-9\-.]{1,64}',
    ]);

    Route::post(
        '/practitioner/{practitionerId}/patient/{patientId}/$revoke',
        [FhirPractitionerPatientController::class, 'revoke']
    )->where([
        'practitionerId' => '[A-Za-z0-9\-.]{1,64}',
        'patientId' => '[A-Za-z0-9\-.]{1,64}',
    ]);

    Route::get(
        '/practitioner/{practitionerId}/patient',
        [FhirPractitionerPatientController::class, 'patients']
    )->where(
        'practitionerId',
        '[A-Za-z0-9\-.]{1,64}'
    );

    Route::get(
        '/patient/{patientId}/practitioner',
        [FhirPractitionerPatientController::class, 'practitioners']
    )->where(
        'patientId',
        '[A-Za-z0-9\-.]{1,64}'
    );
});