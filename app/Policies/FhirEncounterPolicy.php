<?php

namespace App\Policies;

use App\Models\FhirEncounter;
use App\Models\FhirPatient;
use App\Models\User;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class FhirEncounterPolicy
{
    public function __construct(
        protected FhirPractitionerPatientService $assignments
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || $this->isDoctorOrNurse($user)
            || $user->practitioner !== null;
    }

    public function view(
        User $user,
        FhirEncounter $encounter
    ): bool {
        return $this->canAccessPatient(
            $user,
            $encounter->patient
        );
    }

    public function create(
        User $user,
        FhirPatient $patient
    ): bool {
        return $this->canAccessPatient($user, $patient);
    }

    public function update(
        User $user,
        FhirEncounter $encounter
    ): bool {
        return $this->canAccessPatient(
            $user,
            $encounter->patient
        );
    }

    public function delete(
        User $user,
        FhirEncounter $encounter
    ): bool {
        return $this->canAccessPatient(
            $user,
            $encounter->patient
        );
    }

    protected function canAccessPatient(
        User $user,
        FhirPatient $patient
    ): bool {
        if ($this->isAdmin($user)) {
            return true;
        }

        if ($this->isDoctorOrNurse($user)) {
            return true;
        }

        $practitioner = $user->practitioner;

        if (!$practitioner) {
            return false;
        }

        return $this->assignments->isAssigned(
            $practitioner,
            $patient
        );
    }

    protected function isDoctorOrNurse(User $user): bool
    {
        return $user->hasAnyRole([
            'doctor',
            'nurse',
        ]);
    }

    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole([
            'admin',
            'super-admin',
        ]);
    }
}
