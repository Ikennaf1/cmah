<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FhirPractitionerPatientController extends Controller
{
    public function __construct(
        protected FhirPractitionerPatientService $assignments
    ) {}

    /**
     * Assign a Patient to a Practitioner.
     */
    public function assign(
        Request $request,
        string $practitionerId,
        string $patientId
    ) {
        Gate::authorize('manage patient assignments');

        $practitioner = $this->assignments
            ->findPractitioner($practitionerId);

        $patient = $this->assignments
            ->findPatient($patientId);

        $this->assignments->assign(
            $practitioner,
            $patient,
            $request->user()
        );

        return FhirResponse::operationOutcome(
            'information',
            'informational',
            'Patient successfully assigned to Practitioner.',
            200
        );
    }

    /**
     * Revoke a Patient assignment.
     */
    public function revoke(
        Request $request,
        string $practitionerId,
        string $patientId
    ) {
        Gate::authorize('manage patient assignments');

        $practitioner = $this->assignments
            ->findPractitioner($practitionerId);

        $patient = $this->assignments
            ->findPatient($patientId);

        $revoked = $this->assignments->revoke(
            $practitioner,
            $patient
        );

        if (!$revoked) {
            return FhirResponse::notFound(
                'No active assignment exists between this Practitioner and Patient.'
            );
        }

        return FhirResponse::operationOutcome(
            'information',
            'informational',
            'Patient assignment successfully revoked.',
            200
        );
    }

    /**
     * List active Patients assigned to a Practitioner.
     */
    public function patients(
        Request $request,
        string $practitionerId
    ) {
        Gate::authorize('manage patient assignments');

        $practitioner = $this->assignments
            ->findPractitioner($practitionerId);

        $count = max(1, min(
            (int) $request->query('_count', 20),
            100
        ));

        $patients = $practitioner->activePatients()
            ->orderBy('fhir_patients.id')
            ->paginate($count);

        $entries = [];

        foreach ($patients->items() as $patient) {
            $entries[] = [
                'fullUrl' => url(
                    "/api/fhir/R4/Patient/{$patient->fhir_id}"
                ),
                'resource' => $patient->getFhirResource(),
                'search' => [
                    'mode' => 'match',
                ],
            ];
        }

        return FhirResponse::resource([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $patients->total(),
            'link' => $this->paginationLinks($request, $patients),
            'entry' => $entries,
        ]);
    }

    /**
     * List active Practitioners assigned to a Patient.
     */
    public function practitioners(
        Request $request,
        string $patientId
    ) {
        Gate::authorize('manage patient assignments');

        $patient = $this->assignments->findPatient($patientId);

        $count = max(1, min(
            (int) $request->query('_count', 20),
            100
        ));

        $practitioners = $patient->activePractitioners()
            ->orderBy('fhir_practitioners.id')
            ->paginate($count);

        $entries = [];

        foreach ($practitioners->items() as $practitioner) {
            $entries[] = [
                'fullUrl' => url(
                    "/api/fhir/R4/Practitioner/{$practitioner->fhir_id}"
                ),
                'resource' => $practitioner->getFhirResource(),
                'search' => [
                    'mode' => 'match',
                ],
            ];
        }

        return FhirResponse::resource([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $practitioners->total(),
            'link' => $this->paginationLinks($request, $practitioners),
            'entry' => $entries,
        ]);
    }

    /**
     * Build pagination links for FHIR Bundles.
     */
    protected function paginationLinks(
        Request $request,
        $paginator
    ): array {
        $links = [
            [
                'relation' => 'self',
                'url' => $request->fullUrl(),
            ],
        ];

        if ($paginator->hasMorePages()) {
            $links[] = [
                'relation' => 'next',
                'url' => $request->fullUrlWithQuery([
                    'page' => $paginator->currentPage() + 1,
                ]),
            ];
        }

        if ($paginator->currentPage() > 1) {
            $links[] = [
                'relation' => 'previous',
                'url' => $request->fullUrlWithQuery([
                    'page' => $paginator->currentPage() - 1,
                ]),
            ];
        }

        return $links;
    }
}
