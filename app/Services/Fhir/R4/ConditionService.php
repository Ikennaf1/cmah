<?php

namespace App\Services\Fhir\R4;

use App\Exceptions\FhirVersionConflictException;
use App\Models\FhirCondition;
use App\Models\FhirConditionHistory;
use App\Models\FhirEncounter;
use App\Models\FhirPatient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ConditionService
{
    public function __construct(
        protected ConditionValidator $validator
    ) {}

    /**
     * Create a new Condition resource.
     */
    public function create(
        array $resource,
        FhirPatient $patient,
        ?FhirEncounter $encounter = null,
        ?User $createdBy = null
    ): FhirCondition {
        // Validate the incoming FHIR Condition resource.
        $resource = $this->validator->validate($resource);
    
        // Ensure an optional Encounter belongs to the supplied Patient.
        if ($encounter !== null) {
            $this->assertEncounterBelongsToPatient($encounter, $patient);
        }
    
        return DB::transaction(function () use (
            $resource,
            $patient,
            $encounter,
            $createdBy
        ): FhirCondition {
            $fhirId = (string) Str::uuid();
    
            // Set server-controlled FHIR fields.
            $resource['resourceType'] = 'Condition';
            $resource['id'] = $fhirId;
    
            // Always use the Patient resolved by the controller.
            $resource['subject'] = array_merge(
                $resource['subject'] ?? [],
                ['reference' => 'Patient/' . $patient->fhir_id]
            );
    
            // Canonicalize the Encounter reference, if supplied.
            if ($encounter !== null) {
                $resource['encounter'] = array_merge(
                    $resource['encounter'] ?? [],
                    ['reference' => 'Encounter/' . $encounter->fhir_id]
                );
            } else {
                unset($resource['encounter']);
            }
    
            $resource = $this->applyServerMetadata($resource, 1);
    
            $condition = FhirCondition::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'encounter_id' => $encounter?->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,
            ]);
    
            // Record the initial version. recorded_by expects a user ID, not a User model.
            $this->recordHistory(
                $condition,
                $condition->resource,
                $condition->version_id,
                'create',
                $createdBy?->id
            );
    
            return $condition;
        });
    }

    /**
     * Update an existing Condition resource.
     *
     * The Patient association cannot be changed through this operation.
     * The Encounter association may be changed or removed.
     */
    public function update(
        FhirCondition $condition,
        array $resource,
        int $expectedVersion,
        ?FhirEncounter $encounter = null,
        ?User $updatedBy = null
    ): FhirCondition {
        return DB::transaction(function () use (
            $condition,
            $resource,
            $expectedVersion,
            $encounter,
            $updatedBy
        ) {
            $condition = FhirCondition::whereKey($condition->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Optimistic concurrency check.
            if ($condition->version_id !== $expectedVersion) {
                throw new FhirVersionConflictException(
                    $expectedVersion,
                    $condition->version_id
                );
            }

            $this->validator->validate($resource);

            $patient = $condition->patient;

            $this->assertEncounterBelongsToPatient($encounter, $patient);

            // Preserve the server-managed logical ID and Patient reference.
            $resource['resourceType'] = 'Condition';
            $resource['id'] = $condition->fhir_id;

            $resource['subject'] = array_merge(
                $resource['subject'] ?? [],
                ['reference' => 'Patient/' . $patient->fhir_id]
            );

            if ($encounter) {
                $resource['encounter'] = array_merge(
                    $resource['encounter'] ?? [],
                    ['reference' => 'Encounter/' . $encounter->fhir_id]
                );
            } else {
                unset($resource['encounter']);
            }

            // Preserve the previous version before replacing it.
            $this->ensureCurrentVersionIsRecorded($condition);

            $newVersion = $condition->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $newVersion
            );

            $condition->update([
                'encounter_id' => $encounter?->id,
                'resource' => $resource,
                'version_id' => $newVersion,
            ]);

            $this->recordHistory(
                $condition,
                $condition->resource,
                $condition->version_id,
                'update',
                $updatedBy?->id
            );

            return $condition->refresh();
        });
    }

    /**
     * Soft-delete a Condition while retaining its final history snapshot.
     */
    public function delete(
        FhirCondition $condition,
        ?User $deletedBy = null
    ): void {
        DB::transaction(function () use ($condition, $deletedBy) {
            $condition = FhirCondition::whereKey($condition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCurrentVersionIsRecorded($condition);

            $newVersion = $condition->version_id + 1;

            $resource = $this->applyServerMetadata(
                $condition->resource,
                $newVersion
            );

            $condition->update([
                'resource' => $resource,
                'version_id' => $newVersion,
            ]);

            $this->recordHistory(
                $condition,
                $condition->resource,
                $condition->version_id,
                'delete',
                $deletedBy?->id
            );

            $condition->delete();
        });
    }

    /**
     * Apply server-managed FHIR metadata.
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

    /**
     * Ensure an Encounter belongs to the same Patient as the Condition.
     */
    protected function assertEncounterBelongsToPatient(
        ?FhirEncounter $encounter,
        FhirPatient $patient
    ): void {
        if (
            $encounter !== null &&
            $encounter->patient_id !== $patient->id
        ) {
            throw new InvalidArgumentException(
                'The specified Encounter does not belong to the Condition Patient.'
            );
        }
    }

    /**
     * Ensure the current resource version has a history snapshot.
     *
     * This also supports older records created before history tracking
     * was introduced.
     */
    protected function ensureCurrentVersionIsRecorded(
        FhirCondition $condition
    ): void {
        $exists = FhirConditionHistory::where(
            'condition_id',
            $condition->id
        )
            ->where('version_id', $condition->version_id)
            ->exists();

        if (! $exists) {
            $this->recordHistory(
                $condition,
                $condition->resource,
                $condition->version_id,
                'update',
                null
            );
        }
    }

    /**
     * Record a version snapshot.
     */
    private function recordHistory(
        FhirCondition $condition,
        array $resource,
        int $version,
        string $action,
        ?int $recordedBy = null
    ): void {
        FhirConditionHistory::create([
            'condition_id' => $condition->id,
            'fhir_id' => $condition->fhir_id,
            'version_id' => $version,
            'resource' => $resource,
            'action' => $action,
            'recorded_by' => $recordedBy,
        ]);
    }
}
