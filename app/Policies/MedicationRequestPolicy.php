<?php

namespace App\Policies;

use App\Models\FhirMedicationRequest;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;

class MedicationRequestPolicy
{
    /**
     * Roles permitted to manage medication requests.
     */
    private function canManageMedicationRequests(User $user): bool
    {
        return $user->hasAnyRole([
            'super-admin',
            'admin',
            'doctor',
            'nurse',
        ]);
    }

    /**
     * Determine whether the user can view medication requests.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageMedicationRequests($user);
    }

    /**
     * Determine whether the user can view a medication request.
     */
    public function view(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        return $this->canManageMedicationRequests($user);
    }

    /**
     * Determine whether the user can create a medication request.
     */
    public function create(
        User $user,
        FhirPatient $patient,
        ?FhirPractitioner $practitioner = null
    ): bool {
        return $this->canManageMedicationRequests($user);
    }

    /**
     * Determine whether the user can update a medication request.
     */
    public function update(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        return $this->canManageMedicationRequests($user);
    }

    /**
     * Determine whether the user can delete a medication request.
     */
    public function delete(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        return $this->canManageMedicationRequests($user);
    }
}