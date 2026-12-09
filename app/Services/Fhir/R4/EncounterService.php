<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirEncounter;
use App\Models\FhirPatient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\FhirEncounterHistory;
use App\Exceptions\FhirVersionConflictException;

class EncounterService
{
    public function __construct(
        protected EncounterValidator $validator
    ) {}

    public function create(
        array $resource,
        FhirPatient $patient,
        ?User $createdBy = null
    ): FhirEncounter {
        $this->validator->validate($resource);

        return DB::transaction(function () use (
            $resource,
            $patient,
            $createdBy
        ) {
            $fhirId = (string) Str::uuid();

            $resource['resourceType'] = 'Encounter';
            $resource['id'] = $fhirId;

            // Store a canonical Patient reference.
            $resource['subject']['reference'] =
                'Patient/' . $patient->fhir_id;

            $resource = $this->applyServerMetadata(
                $resource,
                1
            );

            $encounter = FhirEncounter::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,
            ]);
            
            $this->recordHistory(
                $encounter,
                $resource,
                1,
                'create',
                $createdBy?->id
            );
            
            return $encounter;
        });
    }

    
    public function update(
        FhirEncounter $encounter,
        array $resource,
        int $expectedVersion,
        ?User $updatedBy = null
    ): FhirEncounter {
        return DB::transaction(function () use (
            $encounter,
            $resource,
            $expectedVersion,
            $updatedBy
        ) {
            // Lock and retrieve the latest database version.
            $encounter = FhirEncounter::whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Compare the client's expected version with the actual version.
            if ($encounter->version_id !== $expectedVersion) {
                throw new FhirVersionConflictException(
                    $expectedVersion,
                    $encounter->version_id
                );
            }

            // Validate the submitted resource.
            $this->validator->validate($resource);

            // Preserve the existing logical ID.
            $resource['resourceType'] = 'Encounter';
            $resource['id'] = $encounter->fhir_id;

            // Preserve the original Patient association.
            $resource['subject'] = array_merge(
                $resource['subject'] ?? [],
                [
                    'reference' => 'Patient/' . $encounter->patient->fhir_id,
                ]
            );

            // Preserve the current version if it has no history record.
            $currentHistoryExists = FhirEncounterHistory::where(
                'encounter_id',
                $encounter->id
            )
                ->where('version_id', $encounter->version_id)
                ->exists();

            if (!$currentHistoryExists) {
                $this->recordHistory(
                    $encounter,
                    $encounter->resource,
                    $encounter->version_id,
                    'snapshot',
                    $encounter->created_by
                );
            }

            // Create the next version.
            $newVersion = $encounter->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            // Persist the updated Encounter.
            $encounter->update([
                'resource' => $resource,
                'version_id' => $newVersion,
            ]);

            // Record the new version in history.
            $this->recordHistory(
                $encounter,
                $resource,
                $newVersion,
                'update',
                $updatedBy?->id
            );

            return $encounter->refresh();
        });
    }


    
    public function delete(
        FhirEncounter $encounter,
        ?User $deletedBy = null
    ): void {
        DB::transaction(function () use ($encounter, $deletedBy) {
            $encounter = FhirEncounter::whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Preserve the current version if this is an older
            // Encounter that predates history tracking.
            $currentExists = FhirEncounterHistory::where(
                'encounter_id',
                $encounter->id
            )->where('version_id', $encounter->version_id)->exists();

            if (!$currentExists) {
                $this->recordHistory(
                    $encounter,
                    $encounter->resource,
                    $encounter->version_id,
                    'snapshot',
                    $encounter->created_by
                );
            }

            $version = $encounter->version_id + 1;

            $resource = $this->applyServerMetadata(
                $encounter->resource,
                $version
            );

            $encounter->update([
                'resource' => $resource,
                'version_id' => $version,
            ]);

            $this->recordHistory(
                $encounter,
                $resource,
                $version,
                'delete',
                $deletedBy?->id
            );

            $encounter->delete();
        });
    }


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

    protected function recordHistory(
        FhirEncounter $encounter,
        array $resource,
        int $version,
        string $action,
        ?int $recordedBy
    ): void {
        FhirEncounterHistory::create([
            'encounter_id' => $encounter->id,
            'fhir_id' => $encounter->fhir_id,
            'version_id' => $version,
            'resource' => $resource,
            'action' => $action,
            'recorded_by' => $recordedBy,
        ]);
    }
}
