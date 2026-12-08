<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirObservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ObservationService
{
    public function __construct(
        protected ObservationValidator $validator
    ) {}

    /**
     * Create a new FHIR Observation.
     */
    public function create(array $resource): FhirObservation
    {
        $this->validator->validate($resource);

        return DB::transaction(function () use ($resource) {
            $fhirId = (string) Str::uuid();

            $resource['resourceType'] = 'Observation';
            $resource['id'] = $fhirId;

            $resource = $this->applyServerMetadata(
                $resource,
                1
            );

            return FhirObservation::create([
                'fhir_id' => $fhirId,
                'resource' => $resource,
                'version_id' => 1,
            ]);
        });
    }

    /**
     * Retrieve an Observation by its FHIR logical ID.
     */
    public function find(string $fhirId): FhirObservation
    {
        return FhirObservation::query()
            ->byFhirId($fhirId)
            ->firstOrFail();
    }

    /**
     * Replace an existing Observation.
     */
    public function update(
        string $fhirId,
        array $resource
    ): FhirObservation {
        $this->validator->validate($resource);

        if (
            isset($resource['id']) &&
            $resource['id'] !== $fhirId
        ) {
            throw ValidationException::withMessages([
                'id' => 'The resource ID must match the ID in the URL.',
            ]);
        }

        return DB::transaction(function () use ($fhirId, $resource) {
            $observation = FhirObservation::query()
                ->byFhirId($fhirId)
                ->lockForUpdate()
                ->firstOrFail();

            $observation->incrementVersion();

            $resource['resourceType'] = 'Observation';
            $resource['id'] = $fhirId;

            $resource = $this->applyServerMetadata(
                $resource,
                $observation->version_id
            );

            $observation->resource = $resource;
            $observation->save();

            return $observation->refresh();
        });
    }

    /**
     * Soft-delete an Observation.
     */
    public function delete(string $fhirId): void
    {
        DB::transaction(function () use ($fhirId) {
            $observation = FhirObservation::query()
                ->byFhirId($fhirId)
                ->lockForUpdate()
                ->firstOrFail();

            $observation->delete();
        });
    }

    /**
     * Apply server-controlled FHIR metadata.
     */
    protected function applyServerMetadata(
        array $resource,
        int $version
    ): array {
        $resource['meta'] = $resource['meta'] ?? [];

        $resource['meta']['versionId'] = (string) $version;
        $resource['meta']['lastUpdated'] = now()
            ->utc()
            ->toISOString();

        return $resource;
    }
}
