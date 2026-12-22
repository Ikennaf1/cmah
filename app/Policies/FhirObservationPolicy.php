<?php

namespace App\Policies;

use App\Models\FhirObservation;
use App\Models\FhirPatient;
use App\Models\User;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class FhirObservationPolicy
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
        FhirObservation $observation
    ): bool {
        $patient = $this->patientFromObservation($observation);

        return $patient !== null
            && $this->canAccessPatient($user, $patient);
    }

    public function create(
        User $user,
        FhirPatient $patient
    ): bool {
        return $this->canAccessPatient($user, $patient);
    }

    public function update(
        User $user,
        FhirObservation $observation
    ): bool {
        return $this->view($user, $observation);
    }

    public function delete(
        User $user,
        FhirObservation $observation
    ): bool {
        return $this->view($user, $observation);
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

    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super-admin']);
    }

    protected function isDoctorOrNurse(User $user): bool
    {
        return $user->hasAnyRole(['doctor', 'nurse']);
    }

    protected function patientFromObservation(
        FhirObservation $observation
    ): ?FhirPatient {
        $reference = data_get(
            $observation->resource,
            'subject.reference'
        );

        if (!is_string($reference)) {
            return null;
        }

        if (!preg_match(
            '~(?:^|/)Patient/([A-Za-z0-9.-]{1,64})$~',
            $reference,
            $matches
        )) {
            return null;
        }

        return FhirPatient::query()
            ->byFhirId($matches[1])
            ->first();
    }
}
