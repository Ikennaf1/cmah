<?php

namespace App\Policies;

use App\Models\FhirMedicationRequest;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class MedicationRequestPolicy
{
    public function __construct(
        protected FhirPractitionerPatientService $assignments
    ) {}

    /**
     * Determine whether the user can view the MedicationRequest list.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'admin',
            'super-admin',
            'doctor',
            'nurse',
        ]);
    }

    /**
     * Determine whether the user can view a MedicationRequest.
     */
    public function view(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        return $this->canViewMedicationRequests($user);
    }

    /**
     * Determine whether the user can create a MedicationRequest.
     */
    public function create(
        User $user,
        FhirPatient $patient,
        ?FhirPractitioner $practitioner = null
    ): bool {
        if ($this->isAdmin($user)) {
            return true;
        }

        $userPractitioner = $user->practitioner;

        if (!$userPractitioner) {
            return false;
        }

        if (
            $practitioner &&
            $practitioner->id !== $userPractitioner->id
        ) {
            return false;
        }

        return $this->assignments->isAssigned(
            $userPractitioner,
            $patient
        );
    }

    /**
     * Determine whether the user can update a MedicationRequest.
     */
    public function update(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->canAccessMedicationRequest(
            $user,
            $medicationRequest
        );
    }

    /**
     * Determine whether the user can delete a MedicationRequest.
     */
    public function delete(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->canAccessMedicationRequest(
            $user,
            $medicationRequest
        );
    }

    /**
     * Check whether a practitioner owns the MedicationRequest
     * and is actively assigned to its Patient.
     */
    protected function canAccessMedicationRequest(
        User $user,
        FhirMedicationRequest $medicationRequest
    ): bool {
        $practitioner = $user->practitioner;

        if (!$practitioner) {
            return false;
        }

        if (
            $medicationRequest->practitioner_id !==
            $practitioner->id
        ) {
            return false;
        }

        return $this->assignments->isAssigned(
            $practitioner,
            $medicationRequest->patient
        );
    }

    /**
     * Determine whether the user can view MedicationRequests.
     */
    protected function canViewMedicationRequests(User $user): bool
    {
        return $user->hasAnyRole([
            'admin',
            'super-admin',
            'doctor',
            'nurse',
        ]);
    }

    /**
     * Check whether the user has the admin role.
     */
    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole([
            'admin',
            'super-admin',
        ]);
    }
}
