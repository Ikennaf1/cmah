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
     * Determine whether the user can view Conditions.
     */
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || $this->isDoctorOrNurse($user)
            || $user->practitioner()->exists();
    }

    /**
     * Determine whether the user can view a Condition.
     */
    public function view(User $user, FhirCondition $condition): bool
    {
        return $this->canAccessPatient($user, $condition->patient);
    }

    /**
     * Determine whether the user can create a Condition.
     */
    public function create(User $user, FhirPatient $patient): bool
    {
        return $this->canAccessPatient($user, $patient);
    }

    /**
     * Determine whether the user can update a Condition.
     */
    public function update(User $user, FhirCondition $condition): bool
    {
        return $this->canAccessPatient($user, $condition->patient);
    }

    /**
     * Determine whether the user can delete a Condition.
     */
    public function delete(User $user, FhirCondition $condition): bool
    {
        return $this->canAccessPatient($user, $condition->patient);
    }

    /**
     * Determine whether the user can access a Patient's Conditions.
     */
    protected function canAccessPatient(
        User $user,
        FhirPatient $patient
    ): bool {
        // Administrators have unrestricted access.
        if ($this->isAdmin($user)) {
            return true;
        }

        // Doctors and nurses have unrestricted access.
        if ($this->isDoctorOrNurse($user)) {
            return true;
        }

        // Other practitioners must have an active Patient assignment.
        $practitioner = $user->practitioner;

        if (! $practitioner) {
            return false;
        }

        return $this->assignments->isAssigned(
            $practitioner,
            $patient
        );
    }

    protected function isDoctorOrNurse(User $user): bool
    {
        return $user->hasAnyRole(['doctor', 'nurse']);
    }

    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super-admin']);
    }
}
