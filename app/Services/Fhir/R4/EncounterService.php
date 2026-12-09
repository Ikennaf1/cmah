<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirEncounter;
use App\Models\FhirPatient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

            return FhirEncounter::create([
                'fhir_id' => $fhirId,
                'patient_id' => $patient->id,
                'resource' => $resource,
                'version_id' => 1,
                'created_by' => $createdBy?->id,
            ]);
        });
    }

    public function update(
        FhirEncounter $encounter,
        array $resource
    ): FhirEncounter {
        $this->validator->validate($resource);

        return DB::transaction(function () use (
            $encounter,
            $resource
        ) {
            $encounter = FhirEncounter::whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Preserve the existing FHIR logical ID.
            $resource['resourceType'] = 'Encounter';
            $resource['id'] = $encounter->fhir_id;

            // Prevent changing the Patient through an ordinary update.
            $resource['subject']['reference'] =
                'Patient/' . $encounter->patient->fhir_id;

            $version = $encounter->version_id + 1;

            $resource = $this->applyServerMetadata(
                $resource,
                $version
            );

            $encounter->update([
                'resource' => $resource,
                'version_id' => $version,
            ]);

            return $encounter->refresh();
        });
    }

    public function delete(FhirEncounter $encounter): void
    {
        $encounter->delete();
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
}
