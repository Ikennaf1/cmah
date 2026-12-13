<?php

namespace App\Services\Fhir\R4;

use App\Exceptions\FhirVersionConflictException;
use App\Models\FhirEncounter;
use App\Models\FhirMedicationRequest;
use App\Models\FhirMedicationRequestHistory;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicationRequestService
{
    public function __construct(
        protected MedicationRequestValidator $validator
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function create(
        array $resource,
        FhirPatient $patient,
        ?FhirPractitioner $practitioner = null,
        ?FhirEncounter $encounter = null,
        ?User $createdBy = null
    ): FhirMedicationRequest {

        $resource = $this->validator->validate($resource);

        return DB::transaction(function () use (
            $resource,
            $patient,
            $practitioner,
            $encounter,
            $createdBy
        ) {

            $fhirId = (string) str()->uuid();

            $resource['resourceType'] = 'MedicationRequest';
            $resource['id'] = $fhirId;

            $resource = $this->normalizeReferences(
                $resource,
                $patient,
                $practitioner,
                $encounter
            );

            $resource = $this->applyServerMetadata($resource, 1);

            $medicationRequest = FhirMedicationRequest::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'practitioner_id' => $practitioner?->id,
                'encounter_id' => $encounter?->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,
            ]);

            $this->recordHistory(
                $medicationRequest,
                $resource,
                'create',
                $createdBy
            );

            return $medicationRequest->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(
        FhirMedicationRequest $medicationRequest,
        array $resource,
        FhirPatient $patient,
        ?FhirPractitioner $practitioner,
        ?FhirEncounter $encounter,
        int $expectedVersion,
        ?User $updatedBy = null
    ): FhirMedicationRequest {

        return DB::transaction(function () use (
            $medicationRequest,
            $resource,
            $patient,
            $practitioner,
            $encounter,
            $expectedVersion,
            $updatedBy
        ) {

            $medicationRequest = FhirMedicationRequest::query()
                ->lockForUpdate()
                ->findOrFail($medicationRequest->id);

            if ($medicationRequest->version_id !== $expectedVersion) {
                throw new FhirVersionConflictException(
                    $expectedVersion,
                    $medicationRequest->version_id
                );
            }

            $resource = $this->validator->validate($resource);

            $resource['resourceType'] = 'MedicationRequest';
            $resource['id'] = $medicationRequest->fhir_id;

            $resource = $this->normalizeReferences(
                $resource,
                $patient,
                $practitioner,
                $encounter
            );

            $newVersion = $medicationRequest->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            $medicationRequest->update([
                'patient_id' => $patient->id,
                'practitioner_id' => $practitioner?->id,
                'encounter_id' => $encounter?->id,
                'resource' => $resource,
                'version_id' => $newVersion,
            ]);

            $this->recordHistory(
                $medicationRequest,
                $resource,
                'update',
                $updatedBy
            );

            return $medicationRequest->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    public function delete(
        FhirMedicationRequest $medicationRequest,
        int $expectedVersion,
        ?User $deletedBy = null
    ): void {

        DB::transaction(function () use (
            $medicationRequest,
            $expectedVersion,
            $deletedBy
        ) {

            $medicationRequest = FhirMedicationRequest::query()
                ->lockForUpdate()
                ->findOrFail($medicationRequest->id);

            if ($medicationRequest->version_id !== $expectedVersion) {
                throw new FhirVersionConflictException(
                    $expectedVersion,
                    $medicationRequest->version_id
                );
            }

            $newVersion = $medicationRequest->version_id + 1;

            $resource = $medicationRequest->resource;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            $medicationRequest->update([
                'resource' => $resource,
                'version_id' => $newVersion,
            ]);

            $this->recordHistory(
                $medicationRequest,
                $resource,
                'delete',
                $deletedBy
            );

            $medicationRequest->delete();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Reference normalization and validation
    |--------------------------------------------------------------------------
    */

    protected function normalizeReferences(
        array $resource,
        FhirPatient $patient,
        ?FhirPractitioner $practitioner,
        ?FhirEncounter $encounter
    ): array {

        /*
         * Patient reference
         */

        $patientReference = data_get(
            $resource,
            'subject.reference'
        );

        $this->assertReferenceMatches(
            $patientReference,
            'Patient',
            $patient->fhir_id,
            'subject.reference'
        );

        $resource['subject']['reference'] =
            "Patient/{$patient->fhir_id}";

        /*
         * Encounter reference
         */

        $encounterReference = data_get(
            $resource,
            'encounter.reference'
        );

        if ($encounter !== null) {

            $this->assertReferenceMatches(
                $encounterReference,
                'Encounter',
                $encounter->fhir_id,
                'encounter.reference'
            );

            if ($encounter->patient_id !== $patient->id) {
                throw ValidationException::withMessages([
                    'encounter.reference' => [
                        'The specified Encounter does not belong to the specified Patient.',
                    ],
                ]);
            }

            $resource['encounter']['reference'] =
                "Encounter/{$encounter->fhir_id}";

        } elseif ($encounterReference !== null) {

            throw ValidationException::withMessages([
                'encounter.reference' => [
                    'A valid Encounter reference is required when an Encounter is supplied.',
                ],
            ]);
        }

        /*
         * Practitioner requester reference
         */

        $requesterReference = data_get(
            $resource,
            'requester.reference'
        );

        if ($practitioner !== null) {

            $this->assertReferenceMatches(
                $requesterReference,
                'Practitioner',
                $practitioner->fhir_id,
                'requester.reference'
            );

            $resource['requester']['reference'] =
                "Practitioner/{$practitioner->fhir_id}";
        }

        return $resource;
    }

    /*
    |--------------------------------------------------------------------------
    | Reference matching
    |--------------------------------------------------------------------------
    */

    protected function assertReferenceMatches(
        ?string $reference,
        string $resourceType,
        string $fhirId,
        string $field
    ): void {

        if (!$reference) {
            throw ValidationException::withMessages([
                $field => [
                    "A valid {$resourceType} reference is required.",
                ],
            ]);
        }

        $path = parse_url($reference, PHP_URL_PATH) ?: $reference;

        $pattern = '~(?:^|/)' .
            preg_quote($resourceType, '~') . '/' .
            preg_quote($fhirId, '~') .
            '(?:/_history/[1-9][0-9]*)?/?$~';

        if (!preg_match($pattern, $path)) {
            throw ValidationException::withMessages([
                $field => [
                    "The supplied reference does not match the specified {$resourceType}.",
                ],
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Server-managed FHIR metadata
    |--------------------------------------------------------------------------
    */

    protected function applyServerMetadata(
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

    /*
    |--------------------------------------------------------------------------
    | Resource history
    |--------------------------------------------------------------------------
    */

    protected function recordHistory(
        FhirMedicationRequest $medicationRequest,
        array $resource,
        string $action,
        ?User $recordedBy = null
    ): void {

        FhirMedicationRequestHistory::create([
            'medication_request_id' => $medicationRequest->id,
            'fhir_id' => $medicationRequest->fhir_id,
            'version_id' => $medicationRequest->version_id,
            'resource' => $resource,
            'action' => $action,
            'recorded_by' => $recordedBy?->id,
        ]);
    }
}
