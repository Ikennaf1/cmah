<?php

namespace App\Policies;

use App\Models\FhirCondition;
use App\Models\FhirPatient;
use App\Models\User;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class ConditionPolicy
{
    public function __construct(
        protected FhirPractitionerPatientService $assignments
    ) {}

    /**
     * Determine whether the user can view any Conditions.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->practitioner()->exists();
    }

    /**
     * Determine whether the user can view a Condition.
     */
    public function view(
        User $user,
        FhirCondition $condition
    ): bool {
        return $this->canAccessPatient(
            $user,
            $condition->patient
        );
    }

    /**
     * Determine whether the user can create a Condition.
     */
    public function create(
        User $user,
        FhirPatient $patient
    ): bool {
        return $this->canAccessPatient($user, $patient);
    }

    /**
     * Determine whether the user can update a Condition.
     */
    public function update(
        User $user,
        FhirCondition $condition
    ): bool {
        return $this->canAccessPatient(
            $user,
            $condition->patient
        );
    }

    /**
     * Determine whether the user can delete a Condition.
     */
    public function delete(
        User $user,
        FhirCondition $condition
    ): bool {
        return $this->canAccessPatient(
            $user,
            $condition->patient
        );
    }

    /**
     * Check whether the user can access a Patient's Conditions.
     */
    protected function canAccessPatient(
        User $user,
        FhirPatient $patient
    ): bool {
        // Admins can access Conditions for every Patient.
        if ($user->hasRole('admin')) {
            return true;
        }

        // Practitioners must have an active Patient assignment.
        $practitioner = $user->practitioner;

        if (! $practitioner) {
            return false;
        }

        return $this->assignments->isAssigned(
            $practitioner,
            $patient
        );
    }
}
