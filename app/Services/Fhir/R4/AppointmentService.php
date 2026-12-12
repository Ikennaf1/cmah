<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirAppointment;
use App\Models\FhirAppointmentHistory;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use App\Exceptions\FhirVersionConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AppointmentService
{
    public function __construct(
        private AppointmentValidator $validator
    ) {
    }

    /**
     * Create an Appointment.
     */
    public function create(
        array $resource,
        FhirPatient $patient,
        FhirPractitioner $practitioner,
        ?User $createdBy = null
    ): FhirAppointment {
        $resource = $this->validator->validate($resource);

        $this->assertParticipantsMatch(
            $resource,
            $patient,
            $practitioner
        );

        return DB::transaction(function () use (
            $resource,
            $patient,
            $practitioner,
            $createdBy
        ): FhirAppointment {
            $fhirId = (string) Str::uuid();

            $resource['resourceType'] = 'Appointment';
            $resource['id'] = $fhirId;

            $resource['participant'] = $this->normalizeParticipants(
                $resource,
                $patient,
                $practitioner
            );

            // Preserve the original creation date if supplied.
            $resource['created'] ??= now()->toIso8601String();

            $resource = $this->applyServerMetadata($resource, 1);

            $appointment = FhirAppointment::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'practitioner_id' => $practitioner->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,
            ]);

            $this->recordHistory(
                $appointment,
                $appointment->resource,
                $appointment->version_id,
                'create',
                $createdBy?->id
            );

            return $appointment;
        });
    }

    /**
     * Update an existing Appointment.
     */
    public function update(
        FhirAppointment $appointment,
        array $resource,
        FhirPatient $patient,
        FhirPractitioner $practitioner,
        int $expectedVersion,
        ?User $updatedBy = null
    ): FhirAppointment {
        return DB::transaction(function () use (
            $appointment,
            $resource,
            $patient,
            $practitioner,
            $expectedVersion,
            $updatedBy
        ): FhirAppointment {
            $appointment = FhirAppointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            $this->assertExpectedVersion(
                $appointment,
                $expectedVersion
            );

            $resource = $this->validator->validate($resource);

            $this->assertParticipantsMatch(
                $resource,
                $patient,
                $practitioner
            );

            // An Appointment's logical ID cannot be changed.
            $resource['resourceType'] = 'Appointment';
            $resource['id'] = $appointment->fhir_id;

            $resource['participant'] = $this->normalizeParticipants(
                $resource,
                $patient,
                $practitioner
            );

            // The original creation date must not change.
            $resource['created'] = $appointment->resource['created']
                ?? $resource['created']
                ?? now()->toIso8601String();

            $newVersion = $appointment->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            $appointment->patient_id = $patient->id;
            $appointment->practitioner_id = $practitioner->id;
            $appointment->resource = $resource;
            $appointment->version_id = $newVersion;

            $appointment->save();

            $this->recordHistory(
                $appointment,
                $appointment->resource,
                $appointment->version_id,
                'update',
                $updatedBy?->id
            );

            return $appointment->fresh();
        });
    }

    /**
     * Soft-delete an Appointment.
     */
    public function delete(
        FhirAppointment $appointment,
        int $expectedVersion,
        ?User $deletedBy = null
    ): void {
        DB::transaction(function () use (
            $appointment,
            $expectedVersion,
            $deletedBy
        ): void {
            $appointment = FhirAppointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            $this->assertExpectedVersion(
                $appointment,
                $expectedVersion
            );

            $resource = $appointment->resource;

            $newVersion = $appointment->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            $appointment->resource = $resource;
            $appointment->version_id = $newVersion;

            $appointment->save();

            $this->recordHistory(
                $appointment,
                $appointment->resource,
                $appointment->version_id,
                'delete',
                $deletedBy?->id
            );

            $appointment->delete();
        });
    }

    /**
     * Apply server-controlled FHIR metadata.
     */
    private function applyServerMetadata(
        array $resource,
        int $version
    ): array {
        $resource['meta'] = array_merge(
            $resource['meta'] ?? [],
            [
                'versionId' => (string) $version,
                'lastUpdated' => now()->toIso8601String(),
            ]
        );

        return $resource;
    }

    /**
     * Ensure the incoming participant references match the resolved models.
     */
    private function assertParticipantsMatch(
        array $resource,
        FhirPatient $patient,
        FhirPractitioner $practitioner
    ): void {
        $patientReference = $this->findParticipantReference(
            $resource,
            'Patient'
        );

        $practitionerReference = $this->findParticipantReference(
            $resource,
            'Practitioner'
        );

        if ($patientReference !== $patient->fhir_id) {
            throw new InvalidArgumentException(
                'The Patient participant does not match the supplied Patient.'
            );
        }

        if ($practitionerReference !== $practitioner->fhir_id) {
            throw new InvalidArgumentException(
                'The Practitioner participant does not match the supplied Practitioner.'
            );
        }
    }

    /**
     * Extract a participant's FHIR logical ID.
     */
    private function findParticipantReference(
        array $resource,
        string $resourceType
    ): ?string {
        foreach ($resource['participant'] ?? [] as $participant) {
            $reference = data_get($participant, 'actor.reference');

            if (
                is_string($reference)
                && preg_match(
                    '~(?:^|/)' . preg_quote($resourceType, '~') . '/([^/]+)$~',
                    $reference,
                    $matches
                )
            ) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Normalize participant references to canonical relative references.
     *
     * Other participant properties are preserved.
     */
    private function normalizeParticipants(
        array $resource,
        FhirPatient $patient,
        FhirPractitioner $practitioner
    ): array {
        $participants = $resource['participant'] ?? [];

        $patientParticipant = null;
        $practitionerParticipant = null;

        foreach ($participants as $participant) {
            $reference = data_get($participant, 'actor.reference');

            if (!is_string($reference)) {
                continue;
            }

            if (preg_match('~(?:^|/)Patient/([^/]+)$~', $reference)) {
                $patientParticipant = $participant;
            } elseif (
                preg_match('~(?:^|/)Practitioner/([^/]+)$~', $reference)
            ) {
                $practitionerParticipant = $participant;
            }
        }

        if ($patientParticipant === null || $practitionerParticipant === null) {
            throw new InvalidArgumentException(
                'Both Patient and Practitioner participants are required.'
            );
        }

        $patientParticipant['actor']['reference'] =
            'Patient/' . $patient->fhir_id;

        $practitionerParticipant['actor']['reference'] =
            'Practitioner/' . $practitioner->fhir_id;

        return [
            $patientParticipant,
            $practitionerParticipant,
        ];
    }

    /**
     * Ensure the supplied version matches the current version.
     */
    private function assertExpectedVersion(
        FhirAppointment $appointment,
        int $expectedVersion
    ): void {
        if ($appointment->version_id !== $expectedVersion) {
            throw new FhirVersionConflictException(
                $expectedVersion,
                $appointment->version_id
            );
        }
    }

    /**
     * Record an Appointment version in history.
     */
    private function recordHistory(
        FhirAppointment $appointment,
        array $resource,
        int $version,
        string $action,
        ?int $recordedBy = null
    ): void {
        FhirAppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'fhir_id' => $appointment->fhir_id,
            'version_id' => $version,
            'resource' => $resource,
            'action' => $action,
            'recorded_by' => $recordedBy,
        ]);
    }
}
