<?php

namespace App\Policies;

use App\Models\FhirAppointment;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class AppointmentPolicy
{
    public function __construct(
        private FhirPractitionerPatientService $assignments
    ) {
    }

    /**
     * Determine whether the user can view the Appointment list.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->practitioner !== null;
    }

    /**
     * Determine whether the user can view an Appointment.
     */
    public function view(
        User $user,
        FhirAppointment $appointment
    ): bool {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->canAccessAppointment($user, $appointment);
    }

    /**
     * Determine whether the user can create an Appointment.
     */
    public function create(
        User $user,
        FhirPatient $patient,
        FhirPractitioner $practitioner
    ): bool {
        if ($user->hasRole('admin')) {
            return true;
        }

        $userPractitioner = $user->practitioner;

        if (!$userPractitioner) {
            return false;
        }

        // A Practitioner can only create appointments for themselves.
        if ($userPractitioner->id !== $practitioner->id) {
            return false;
        }

        // The Patient must be actively assigned to the Practitioner.
        return $this->assignments->isAssigned(
            $userPractitioner,
            $patient
        );
    }

    /**
     * Determine whether the user can update an Appointment.
     */
    public function update(
        User $user,
        FhirAppointment $appointment
    ): bool {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->canAccessAppointment($user, $appointment);
    }

    /**
     * Determine whether the user can delete an Appointment.
     */
    public function delete(
        User $user,
        FhirAppointment $appointment
    ): bool {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->canAccessAppointment($user, $appointment);
    }

    /**
     * Check whether the Practitioner can access this Appointment.
     */
    private function canAccessAppointment(
        User $user,
        FhirAppointment $appointment
    ): bool {
        $practitioner = $user->practitioner;

        if (!$practitioner) {
            return false;
        }

        // The Appointment must belong to this Practitioner.
        if ($appointment->practitioner_id !== $practitioner->id) {
            return false;
        }

        // The Patient must still be actively assigned to this Practitioner.
        return $this->assignments->isAssigned(
            $practitioner,
            $appointment->patient
        );
    }
}
