<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;

class FhirPractitionerPatientService
{
    public function assign(
        FhirPractitioner $practitioner,
        FhirPatient $patient,
        ?User $assignedBy = null
    ): void {
        $now = now();

        DB::table('fhir_practitioner_patient')->upsert(
            [[
                'practitioner_id' => $practitioner->id,
                'patient_id' => $patient->id,
                'assigned_by' => $assignedBy?->id,
                'status' => 'active',
                'assigned_at' => $now,
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['practitioner_id', 'patient_id'],
            [
                'assigned_by',
                'status',
                'assigned_at',
                'revoked_at',
                'updated_at',
            ]
        );
    }

    public function revoke(
        FhirPractitioner $practitioner,
        FhirPatient $patient
    ): bool {
        return DB::table('fhir_practitioner_patient')
            ->where('practitioner_id', $practitioner->id)
            ->where('patient_id', $patient->id)
            ->where('status', 'active')
            ->update([
                'status' => 'inactive',
                'revoked_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }

    public function isAssigned(
        FhirPractitioner $practitioner,
        FhirPatient $patient
    ): bool {
        return DB::table('fhir_practitioner_patient')
            ->where('practitioner_id', $practitioner->id)
            ->where('patient_id', $patient->id)
            ->where('status', 'active')
            ->exists();
    }

    public function practitionerFor(User $user): FhirPractitioner
    {
        $practitioner = $user->practitioner;

        if (!$practitioner) {
            throw new AuthorizationException(
                'This account is not linked to a Practitioner.'
            );
        }

        return $practitioner;
    }

    public function findPatient(string $fhirId): FhirPatient
    {
        return FhirPatient::query()
            ->byFhirId($fhirId)
            ->firstOrFail();
    }

    public function findPractitioner(string $fhirId): FhirPractitioner
    {
        return FhirPractitioner::query()
            ->byFhirId($fhirId)
            ->firstOrFail();
    }

    public function patientFromReference(
        ?string $reference
    ): ?FhirPatient {
        if (!$reference) {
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

    public function assignedPatientFhirIds(
        FhirPractitioner $practitioner
    ): array {
        return $practitioner->activePatients()
            ->pluck('fhir_patients.fhir_id')
            ->all();
    }
}
