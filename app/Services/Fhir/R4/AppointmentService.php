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
use Carbon\CarbonImmutable;

class AppointmentService
{
    private const BLOCKING_STATUSES = [
        'pending',
        'booked',
        'arrived',
        'checked-in',
    ];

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

            $schedule = $this->extractScheduleDetails($resource);

            // Serialize booking attempts for this Practitioner.
            $this->lockPractitionerSchedule($practitioner);

            // Check for overlapping appointments.
            $this->assertNoScheduleConflict(
                $practitioner,
                $schedule['start_at'],
                $schedule['end_at'],
                $schedule['schedule_status']
            );

            $fhirId = (string) Str::uuid();

            $resource['resourceType'] = 'Appointment';
            $resource['id'] = $fhirId;

            $resource['participant'] = $this->normalizeParticipants(
                $resource,
                $patient,
                $practitioner
            );

            $resource['created'] ??= now()->toIso8601String();

            $resource = $this->applyServerMetadata($resource, 1);

            $appointment = FhirAppointment::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'practitioner_id' => $practitioner->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,

                'start_at' => $schedule['start_at'],
                'end_at' => $schedule['end_at'],
                'schedule_status' => $schedule['schedule_status'],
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

            $schedule = $this->extractScheduleDetails($resource);

            // Lock the new Practitioner schedule.
            $this->lockPractitionerSchedule($practitioner);

            // Exclude the current Appointment from the conflict check.
            $this->assertNoScheduleConflict(
                $practitioner,
                $schedule['start_at'],
                $schedule['end_at'],
                $schedule['schedule_status'],
                $appointment->id
            );

            $resource['resourceType'] = 'Appointment';
            $resource['id'] = $appointment->fhir_id;

            $resource['participant'] = $this->normalizeParticipants(
                $resource,
                $patient,
                $practitioner
            );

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

            $appointment->start_at = $schedule['start_at'];
            $appointment->end_at = $schedule['end_at'];
            $appointment->schedule_status = $schedule['schedule_status'];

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


/**
 * Extract and normalize scheduling details.
 */
private function extractScheduleDetails(array $resource): array
{
    $start = CarbonImmutable::parse($resource['start'])
        ->utc();

    $end = CarbonImmutable::parse($resource['end'])
        ->utc();

    if ($end->lessThanOrEqualTo($start)) {
        throw new InvalidArgumentException(
            'Appointment end must be after appointment start.'
        );
    }

    return [
        'start_at' => $start,
        'end_at' => $end,
        'schedule_status' => $resource['status'],
    ];
}

/**
 * Lock the Practitioner row before checking availability.
 */
private function lockPractitionerSchedule(
    FhirPractitioner $practitioner
): void {
    FhirPractitioner::query()
        ->lockForUpdate()
        ->findOrFail($practitioner->id);
}

    /**
     * Ensure the Practitioner has no overlapping appointment.
     */
    private function assertNoScheduleConflict(
        FhirPractitioner $practitioner,
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $status,
        ?int $ignoreAppointmentId = null
    ): void {
        if (!in_array($status, self::BLOCKING_STATUSES, true)) {
            return;
        }

        $query = FhirAppointment::query()
            ->where('practitioner_id', $practitioner->id)
            ->whereIn('schedule_status', self::BLOCKING_STATUSES)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start);

        if ($ignoreAppointmentId !== null) {
            $query->where('id', '!=', $ignoreAppointmentId);
        }

        if ($query->exists()) {
            throw new InvalidArgumentException(
                'The Practitioner already has an appointment scheduled during this period.'
            );
        }
    }

}
