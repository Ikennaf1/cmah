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

    /**
     * Can the User search Observations?
     */
    public function viewAny(User $user): bool
    {
        return $user->practitioner()->exists();
    }

    /**
     * Can the User view this Observation?
     */
    public function view(
        User $user,
        FhirObservation $observation
    ): bool {
        $patient = $this->patientFromObservation($observation);

        if (!$patient) {
            return false;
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

    /**
     * Can the User create an Observation for this Patient?
     */
    public function create(
        User $user,
        FhirPatient $patient
    ): bool {
        $practitioner = $user->practitioner;

        if (!$practitioner) {
            return false;
        }

        return $this->assignments->isAssigned(
            $practitioner,
            $patient
        );
    }

    /**
     * Can the User update this Observation?
     */
    public function update(
        User $user,
        FhirObservation $observation
    ): bool {
        return $this->view($user, $observation);
    }

    /**
     * Can the User delete this Observation?
     */
    public function delete(
        User $user,
        FhirObservation $observation
    ): bool {
        return $this->view($user, $observation);
    }

    /**
     * Resolve the Patient referenced by an Observation.
     */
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

        /*
         * Supports:
         * Patient/123
         * https://example.com/fhir/Patient/123
         */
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
