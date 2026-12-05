<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirPractitioner;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PractitionerService
{
    public function __construct(
        protected PractitionerValidator $validator
    ) {
    }

    /**
     * Create a new Practitioner resource.
     */
    public function create(array $resource): FhirPractitioner
    {
        // Validate the incoming resource.
        $this->validator->validate($resource);

        return DB::transaction(function () use ($resource) {

            // Generate a server-controlled FHIR logical ID.
            $fhirId = (string) Str::uuid();

            // Initialize metadata.
            $resource['resourceType'] = 'Practitioner';
            $resource['id'] = $fhirId;

            $meta = $resource['meta'] ?? [];

            $meta['versionId'] = '1';
            $meta['lastUpdated'] = now()->utc()->toIso8601String();

            $resource['meta'] = $meta;

            // Store the complete FHIR resource.
            return FhirPractitioner::create([
                'fhir_id' => $fhirId,
                'resource' => $resource,
                'version_id' => 1,
            ]);
        });
    }

    /**
     * Retrieve a Practitioner by FHIR logical ID.
     */
    public function find(string $fhirId): FhirPractitioner
    {
        return FhirPractitioner::query()
            ->byFhirId($fhirId)
            ->firstOrFail();
    }

    /**
     * Update an existing Practitioner resource.
     */
    public function update(
        string $fhirId,
        array $resource
    ): FhirPractitioner {

        // Validate the incoming resource.
        $this->validator->validate($resource);

        // Prevent changing the resource's logical ID.
        if (
            isset($resource['id']) &&
            $resource['id'] !== $fhirId
        ) {
            throw ValidationException::withMessages([
                'id' => [
                    'The resource ID must match the ID in the request URL.'
                ],
            ]);
        }

        return DB::transaction(function () use ($fhirId, $resource) {

            // Lock the record to prevent simultaneous updates.
            $practitioner = FhirPractitioner::query()
                ->byFhirId($fhirId)
                ->lockForUpdate()
                ->firstOrFail();

            // Increment the resource version.
            $newVersion = $practitioner->version_id + 1;

            // Preserve the URL resource ID.
            $resource['resourceType'] = 'Practitioner';
            $resource['id'] = $fhirId;

            // Update server-managed metadata.
            $meta = $resource['meta'] ?? [];

            $meta['versionId'] = (string) $newVersion;
            $meta['lastUpdated'] = now()->utc()->toIso8601String();

            $resource['meta'] = $meta;

            // Replace the complete resource.
            $practitioner->resource = $resource;
            $practitioner->version_id = $newVersion;

            $practitioner->save();

            return $practitioner->refresh();
        });
    }

    /**
     * Soft-delete a Practitioner resource.
     */
    public function delete(string $fhirId): bool
    {
        return DB::transaction(function () use ($fhirId) {

            $practitioner = FhirPractitioner::query()
                ->byFhirId($fhirId)
                ->lockForUpdate()
                ->firstOrFail();

            return (bool) $practitioner->delete();
        });
    }
}
