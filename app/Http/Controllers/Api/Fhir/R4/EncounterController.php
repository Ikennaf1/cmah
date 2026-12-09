<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirEncounter;
use App\Services\Fhir\R4\EncounterService;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class EncounterController extends Controller
{
    public function __construct(
        protected EncounterService $service,
        protected FhirPractitionerPatientService $assignments
    ) {}

    /**
     * Search Encounters.
     */
    #[OA\Get(
        path: '/fhir/r4/encounter',
        operationId: 'searchEncounters',
        summary: 'Search Encounters',
        security: [['BearerAuth' => []]],
        tags: ['Encounter'],
        parameters: [
            new OA\Parameter(
                name: 'subject',
                in: 'query',
                required: false,
                description: 'Patient reference, e.g. Patient/{id}',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                description: 'Encounter status',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 20)
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Encounter search results'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', FhirEncounter::class);

        $user = $request->user();

        $query = FhirEncounter::query()->with('patient');

        // Admins can search all Encounters.
        // Practitioners can only search Encounters belonging
        // to Patients actively assigned to them.
        if (!$user->hasRole('admin')) {
            $practitioner = $user->practitioner;

            if (!$practitioner) {
                return FhirResponse::forbidden();
            }

            $query->whereHas(
                'patient.activePractitioners',
                function ($builder) use ($practitioner) {
                    $builder->where(
                        'fhir_practitioners.id',
                        $practitioner->id
                    );
                }
            );
        }

        // Filter by Patient.
        if ($request->filled('subject')) {
            $patient = $this->assignments->patientFromReference(
                $request->query('subject')
            );

            if (!$patient) {
                return FhirResponse::validationErrors([
                    'subject' => [
                        'A valid Patient reference is required.',
                    ],
                ]);
            }

            $query->where('patient_id', $patient->id);
        }

        // Filter by Encounter status.
        if ($request->filled('status')) {
            $query->where(
                'resource->status',
                $request->query('status')
            );
        }

        $perPage = min(
            max((int) $request->query('_count', 20), 1),
            100
        );

        $encounters = $query
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return FhirResponse::resource([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $encounters->total(),
            'link' => [
                [
                    'relation' => 'self',
                    'url' => $request->fullUrl(),
                ],
            ],
            'entry' => collect($encounters->items())
                ->map(function (FhirEncounter $encounter) {
                    return [
                        'fullUrl' => url(
                            "/fhir/r4/Encounter/{$encounter->fhir_id}"
                        ),
                        'resource' => $encounter->resource,
                        'search' => [
                            'mode' => 'match',
                        ],
                    ];
                })
                ->values()
                ->all(),
        ]);
    }

    /**
     * Create an Encounter.
     */
    #[OA\Post(
        path: '/fhir/r4/encounter',
        operationId: 'createEncounter',
        summary: 'Create an Encounter',
        security: [['BearerAuth' => []]],
        tags: ['Encounter'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Encounter'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Encounter created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(Request $request)
    {
        $patient = $this->assignments->patientFromReference(
            data_get($request->all(), 'subject.reference')
        );

        if (!$patient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.',
                ],
            ]);
        }

        $this->authorize(
            'create',
            [FhirEncounter::class, $patient]
        );

        $encounter = $this->service->create(
            $request->all(),
            $patient,
            $request->user()
        );

        return FhirResponse::resource(
            $encounter->resource,
            201,
            [
                'Location' => url(
                    "/fhir/r4/encounter/{$encounter->fhir_id}/_history/1"
                ),
                'ETag' => 'W/"1"',
                'Last-Modified' => $encounter->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Retrieve an Encounter.
     */
    #[OA\Get(
        path: '/fhir/r4/encounter/{id}',
        operationId: 'showEncounter',
        summary: 'Retrieve an Encounter',
        security: [['BearerAuth' => []]],
        tags: ['Encounter'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Encounter found'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function show(string $id)
    {
        $encounter = FhirEncounter::byFhirId($id)->firstOrFail();

        $this->authorize('view', $encounter);

        return FhirResponse::resource(
            $encounter->resource,
            200,
            [
                'ETag' => 'W/"' . $encounter->version_id . '"',
                'Last-Modified' => $encounter->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Update an Encounter.
     */
    #[OA\Put(
        path: '/fhir/r4/encounter/{id}',
        operationId: 'updateEncounter',
        summary: 'Update an Encounter',
        security: [['BearerAuth' => []]],
        tags: ['Encounter'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Encounter'
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Encounter updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $encounter = FhirEncounter::byFhirId($id)->firstOrFail();

        $this->authorize('update', $encounter);

        $submittedPatient = $this->assignments->patientFromReference(
            data_get($request->all(), 'subject.reference')
        );

        if (!$submittedPatient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.',
                ],
            ]);
        }

        if ($submittedPatient->id !== $encounter->patient_id) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'The Patient reference cannot be changed when updating an Encounter.',
                ],
            ]);
        }

        $encounter = $this->service->update(
            $encounter,
            $request->all(),
            $request->user()
        );

        return FhirResponse::resource(
            $encounter->resource,
            200,
            [
                'ETag' => 'W/"' . $encounter->version_id . '"',
                'Last-Modified' => $encounter->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Delete an Encounter.
     */
    #[OA\Delete(
        path: '/fhir/r4/encounter/{id}',
        operationId: 'deleteEncounter',
        summary: 'Delete an Encounter',
        security: [['BearerAuth' => []]],
        tags: ['Encounter'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Encounter deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function destroy(string $id)
    {
        $encounter = FhirEncounter::byFhirId($id)->firstOrFail();

        $this->authorize('delete', $encounter);

        $this->service->delete(
            $encounter,
            request()->user()
        );

        return response()->noContent();
    }
}
