<?php

namespace App\Services\Fhir\R4;

use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientService
{
    public function __construct(
        protected PatientValidator $validator,
        protected FhirPractitionerPatientService $assignments
    ) {}

    public function create(
        array $resource,
        ?FhirPractitioner $enrollingPractitioner = null,
        ?User $createdBy = null
    ): FhirPatient {
        $this->validator->validate($resource);

        return DB::transaction(function () use (
            $resource,
            $enrollingPractitioner,
            $createdBy
        ) {
            $fhirId = (string) Str::uuid();

            $resource['resourceType'] = 'Patient';
            $resource['id'] = $fhirId;

            $resource = $this->applyServerMetadata($resource, 1);

            $patient = FhirPatient::create([
                'fhir_id' => $fhirId,
                'resource' => $resource,
                'version_id' => 1,
            ]);

            // Automatically assign the Patient to the enrolling Practitioner.
            if ($enrollingPractitioner) {
                $this->assignments->assign(
                    $enrollingPractitioner,
                    $patient,
                    $createdBy
                );
            }

            return $patient;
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
}
