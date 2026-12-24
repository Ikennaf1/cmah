<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirEncounter;
use App\Models\FhirMedicationRequest;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Services\Fhir\R4\MedicationRequestService;
use App\Services\Fhir\R4\MedicationRequestValidator;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Services\Fhir\R4\FhirResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use App\Models\FhirMedicationRequestHistory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use OpenApi\Attributes as OA;

class MedicationRequestController extends Controller
{
    public function __construct(
        protected MedicationRequestService $service,
        protected MedicationRequestValidator $validator,
        protected FhirPractitionerPatientService $assignments
    ) {}


    /**
     * Search MedicationRequests.
     *
     * GET /MedicationRequest?subject=Patient/{id}
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', FhirMedicationRequest::class);

        // A patient subject is required for this search.
        $subjectReference = $request->query('subject');

        $patientId = $this->extractReferenceId(
            $subjectReference,
            'Patient'
        );

        if (!$patientId) {
            return FhirResponse::validationErrors([
                'subject' => [
                    'A valid Patient reference is required. Expected format: Patient/{id}.'
                ],
            ]);
        }

        // Resolve the Patient using its FHIR logical ID.
        $patient = FhirPatient::query()
            ->where('fhir_id', $patientId)
            ->first();

        if (!$patient) {
            return FhirResponse::notFound(
                'Patient',
                $patientId
            );
        }

        // Doctors and nurses with permission to view MedicationRequests
        // can access the selected patient's records without an assignment check.
        $query = FhirMedicationRequest::query()
            ->where('patient_id', $patient->id);

        // Pagination.
        $count = min(
            max((int) $request->query('_count', 20), 1),
            100
        );

        $page = max(
            (int) $request->query('_page', 1),
            1
        );

        $total = (clone $query)->count();

        $medicationRequests = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->skip(($page - 1) * $count)
            ->take($count)
            ->get();

        // Construct FHIR search Bundle entries.
        $entries = [];

        foreach ($medicationRequests as $medicationRequest) {
            $resourceUrl = url(
                "/api/v1/fhir/r4/medication-request/{$medicationRequest->fhir_id}"
            );

            $entries[] = [
                'fullUrl' => $resourceUrl,
                'resource' => $medicationRequest->resource,
                'search' => [
                    'mode' => 'match',
                ],
            ];
        }

        $bundle = [
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $total,
            'link' => [
                [
                    'relation' => 'self',
                    'url' => $request->fullUrl(),
                ],
            ],
            'entry' => $entries,
        ];

        // Previous page.
        if ($page > 1) {
            $queryParams = $request->query();
            $queryParams['_page'] = $page - 1;

            $bundle['link'][] = [
                'relation' => 'previous',
                'url' => $request->url()
                    . '?' . http_build_query($queryParams),
            ];
        }

        // Next page.
        if (($page * $count) < $total) {
            $queryParams = $request->query();
            $queryParams['_page'] = $page + 1;

            $bundle['link'][] = [
                'relation' => 'next',
                'url' => $request->url()
                    . '?' . http_build_query($queryParams),
            ];
        }

        return FhirResponse::resource($bundle);
    }


    #[OA\Post(
        path: '/fhir/r4/medication-request',
        operationId: 'createMedicationRequest',
        summary: 'Create a MedicationRequest',
        description: 'Creates a new FHIR R4 MedicationRequest resource.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/fhir+json',
                    schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                )
            ]
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'MedicationRequest created successfully.',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'Canonical URL of the created resource version.',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'ETag',
                        description: 'Version identifier.',
                        schema: new OA\Schema(type: 'string', example: 'W/"1"')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification timestamp.',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation or reference resolution failed.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Create a MedicationRequest.
     */
    public function store(Request $request)
    {
        $data = $this->validator->validate($request->all());

        // Resolve the required Patient.
        $patientId = $this->extractReferenceId(
            data_get($data, 'subject.reference'),
            'Patient'
        );

        if (!$patientId) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.'
                ],
            ]);
        }

        $patient = $this->assignments->findPatient($patientId);

        if (!$patient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'The referenced Patient does not exist.'
                ],
            ]);
        }

        // Resolve an optional Practitioner requester.
        $practitioner = null;
        $requesterReference = data_get($data, 'requester.reference');

        if ($requesterReference) {
            $requester = $this->parseActorReference($requesterReference);

            if ($requester && $requester['type'] === 'Practitioner') {
                $practitioner = $this->assignments->findPractitioner(
                    $requester['id']
                );

                if (!$practitioner) {
                    return FhirResponse::validationErrors([
                        'requester.reference' => [
                            'The referenced Practitioner does not exist.'
                        ],
                    ]);
                }
            }
        }

        // Resolve an optional Encounter.
        $encounter = null;
        $encounterReference = data_get($data, 'encounter.reference');

        if ($encounterReference) {
            $encounterId = $this->extractReferenceId(
                $encounterReference,
                'Encounter'
            );

            if (!$encounterId) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'A valid Encounter reference is required.'
                    ],
                ]);
            }

            $encounter = FhirEncounter::query()
                ->where('fhir_id', $encounterId)
                ->first();

            if (!$encounter) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The referenced Encounter does not exist.'
                    ],
                ]);
            }

            if ($encounter->patient_id !== $patient->id) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The Encounter does not belong to the referenced Patient.'
                    ],
                ]);
            }
        }

        Gate::authorize('create', [
            FhirMedicationRequest::class,
            $patient,
            $practitioner,
        ]);

        // The service expects a Practitioner reference when a Practitioner
        // model is supplied. Populate it when the requester was omitted.
        if ($practitioner && !data_get($data, 'requester.reference')) {
            data_set(
                $data,
                'requester.reference',
                'Practitioner/' . $practitioner->fhir_id
            );
        }

        $medicationRequest = $this->service->create(
            $data,
            $patient,
            $practitioner,
            $encounter,
            $request->user()
        );

        return FhirResponse::resource(
            $medicationRequest->resource,
            201,
            [
                'Location' => url(
                    "/api/fhir/r4/medication-request/{$medicationRequest->fhir_id}/_history/1"
                ),
                'ETag' => 'W/"1"',
                'Last-Modified' => $medicationRequest->updated_at
                    ->toRfc7231String(),
            ]
        );
    }



    #[OA\Get(
        path: '/fhir/r4/medication-request/{id}',
        operationId: 'showMedicationRequest',
        summary: 'Get a MedicationRequest',
        description: 'Retrieves a MedicationRequest by its FHIR logical ID.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'FHIR logical ID of the MedicationRequest.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'MedicationRequest retrieved successfully.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(type: 'string', example: 'W/"1"')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 404,
                description: 'MedicationRequest not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Retrieve a MedicationRequest by its FHIR logical ID.
     */
    public function show(string $id)
    {
        $medicationRequest = FhirMedicationRequest::query()
            ->byFhirId($id)
            ->first();

        if (!$medicationRequest) {
            return FhirResponse::notFound(
                'MedicationRequest',
                $id
            );
        }

        Gate::authorize('view', $medicationRequest);

        return FhirResponse::resource(
            $medicationRequest->resource,
            200,
            [
                'ETag' => 'W/"' . $medicationRequest->version_id . '"',
                'Last-Modified' => $medicationRequest->updated_at
                    ->toRfc7231String(),
            ]
        );
    }



    #[OA\Put(
        path: '/fhir/r4/medication-request/{id}',
        operationId: 'updateMedicationRequest',
        summary: 'Update a MedicationRequest',
        description: 'Updates an existing MedicationRequest. The If-Match header is required to prevent accidental overwrites.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'FHIR logical ID of the MedicationRequest.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'If-Match',
                description: 'Expected resource version. Example: W/"1".',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'string', example: 'W/"1"')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/fhir+json',
                    schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                )
            ]
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'MedicationRequest updated successfully.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(type: 'string', example: 'W/"2"')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 404,
                description: 'MedicationRequest not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 412,
                description: 'Version conflict. The resource has changed since the supplied version.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 428,
                description: 'If-Match header is required.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Update a MedicationRequest.
     */
    public function update(Request $request, string $id)
    {
        $medicationRequest = FhirMedicationRequest::query()
            ->byFhirId($id)
            ->first();

        if (!$medicationRequest) {
            return FhirResponse::notFound(
                'MedicationRequest',
                $id
            );
        }

        Gate::authorize('update', $medicationRequest);

        $expectedVersion = $this->parseIfMatch(
            $request->header('If-Match')
        );

        if (!$expectedVersion) {
            return FhirResponse::validationErrors([
                'If-Match' => [
                    'A valid If-Match header is required. Expected format: W/"version".'
                ],
            ], 428);
        }

        $data = $this->validator->validate($request->all());

        // Resolve the Patient.
        $patientId = $this->extractReferenceId(
            data_get($data, 'subject.reference'),
            'Patient'
        );

        if (!$patientId) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.'
                ],
            ]);
        }

        $patient = $this->assignments->findPatient($patientId);

        if (!$patient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'The referenced Patient does not exist.'
                ],
            ]);
        }

        // Resolve an optional Practitioner requester.
        $practitioner = null;
        $requesterReference = data_get($data, 'requester.reference');

        if ($requesterReference) {
            $requester = $this->parseActorReference($requesterReference);

            if ($requester && $requester['type'] === 'Practitioner') {
                $practitioner = $this->assignments->findPractitioner(
                    $requester['id']
                );

                if (!$practitioner) {
                    return FhirResponse::validationErrors([
                        'requester.reference' => [
                            'The referenced Practitioner does not exist.'
                        ],
                    ]);
                }
            }
        }

        // Resolve an optional Encounter.
        $encounter = null;
        $encounterReference = data_get($data, 'encounter.reference');

        if ($encounterReference) {
            $encounterId = $this->extractReferenceId(
                $encounterReference,
                'Encounter'
            );

            if (!$encounterId) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'A valid Encounter reference is required.'
                    ],
                ]);
            }

            $encounter = FhirEncounter::query()
                ->where('fhir_id', $encounterId)
                ->first();

            if (!$encounter) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The referenced Encounter does not exist.'
                    ],
                ]);
            }

            if ($encounter->patient_id !== $patient->id) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The Encounter does not belong to the referenced Patient.'
                    ],
                ]);
            }
        }

        if ($practitioner && !$requesterReference) {
            data_set(
                $data,
                'requester.reference',
                'Practitioner/' . $practitioner->fhir_id
            );
        }

        $updated = $this->service->update(
            $medicationRequest,
            $data,
            $patient,
            $practitioner,
            $encounter,
            $expectedVersion,
            $request->user()
        );

        return FhirResponse::resource(
            $updated->resource,
            200,
            [
                'ETag' => 'W/"' . $updated->version_id . '"',
                'Last-Modified' => $updated->updated_at
                    ->toRfc7231String(),
            ]
        );
    }



    #[OA\Delete(
        path: '/fhir/r4/medication-request/{id}',
        operationId: 'deleteMedicationRequest',
        summary: 'Delete a MedicationRequest',
        description: 'Soft-deletes a MedicationRequest after checking its expected version.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'FHIR logical ID of the MedicationRequest.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'If-Match',
                description: 'Expected resource version. Example: W/"1".',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'string', example: 'W/"1"')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'MedicationRequest deleted successfully.'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 404,
                description: 'MedicationRequest not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 412,
                description: 'Version conflict.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 428,
                description: 'If-Match header is required.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Delete a MedicationRequest.
     */
    public function destroy(Request $request, string $id)
    {
        $medicationRequest = FhirMedicationRequest::query()
            ->byFhirId($id)
            ->first();

        if (!$medicationRequest) {
            return FhirResponse::notFound(
                'MedicationRequest',
                $id
            );
        }

        Gate::authorize('delete', $medicationRequest);

        $expectedVersion = $this->parseIfMatch(
            $request->header('If-Match')
        );

        if (!$expectedVersion) {
            return FhirResponse::validationErrors([
                'If-Match' => [
                    'A valid If-Match header is required. Expected format: W/"version".'
                ],
            ], 428);
        }

        $this->service->delete(
            $medicationRequest,
            $expectedVersion,
            $request->user()
        );

        return response()->noContent();
    }

    /**
     * Extract a logical ID from a relative or absolute FHIR reference.
     */
    protected function extractReferenceId(
        ?string $reference,
        string $resourceType
    ): ?string {
        if (!$reference) {
            return null;
        }

        $path = parse_url($reference, PHP_URL_PATH) ?: $reference;

        $pattern = '~(?:^|/)'
            . preg_quote($resourceType, '~')
            . '/([^/]+)(?:/_history/[1-9][0-9]*)?/?$~';

        if (!preg_match($pattern, $path, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Parse a FHIR actor reference such as Practitioner/{id}.
     */
    protected function parseActorReference(?string $reference): ?array
    {
        if (!$reference) {
            return null;
        }

        foreach (['Practitioner', 'Patient', 'Organization', 'RelatedPerson', 'Device'] as $type) {
            $id = $this->extractReferenceId($reference, $type);

            if ($id !== null) {
                return [
                    'type' => $type,
                    'id' => $id,
                ];
            }
        }

        return null;
    }

    /**
     * Parse a weak ETag supplied through If-Match.
     */
    protected function parseIfMatch(?string $header): ?int
    {
        if (!$header) {
            return null;
        }

        if (!preg_match('/^W\/"([1-9][0-9]*)"$/', trim($header), $matches)) {
            return null;
        }

        return (int) $matches[1];
    }


    /*
    |***** HISTORY *****|
    */



    #[OA\Get(
        path: '/fhir/r4/medication-request/{id}/_history',
        operationId: 'medicationRequestHistory',
        summary: 'Get MedicationRequest history',
        description: 'Returns the version history of a specific MedicationRequest as a FHIR history Bundle.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the MedicationRequest.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: '_since',
                in: 'query',
                description: 'Only return versions recorded at or after this date and time.',
                schema: new OA\Schema(type: 'string', format: 'date-time')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                description: 'Maximum number of history entries to return. Maximum 100.',
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 20)
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                description: 'Page number.',
                schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'MedicationRequest history returned successfully.',
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/Bundle')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 404,
                description: 'MedicationRequest not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Retrieve the version history of one MedicationRequest.
     *
     * GET /MedicationRequest/{id}/_history
     */
    public function history(Request $request, string $id)
    {
        $medicationRequest = FhirMedicationRequest::withTrashed()
            ->byFhirId($id)
            ->first();

        if (!$medicationRequest) {
            return FhirResponse::notFound('MedicationRequest', $id);
        }

        Gate::authorize('view', $medicationRequest);

        $query = $medicationRequest->history();

        if ($request->filled('_since')) {
            $query->where(
                'created_at',
                '>=',
                Carbon::parse($request->query('_since'))
            );
        }

        $count = min(
            max((int) $request->query('_count', 20), 1),
            100
        );

        $page = max((int) $request->query('_page', 1), 1);

        $total = (clone $query)->count();

        $versions = $query
            ->orderByDesc('version_id')
            ->skip(($page - 1) * $count)
            ->take($count)
            ->get();

        return FhirResponse::resource(
            $this->buildHistoryBundle(
                $versions,
                $total,
                $request,
                $count,
                $page
            )
        );
    }



    #[OA\Get(
        path: '/fhir/r4/medication-request/{id}/_history/{versionId}',
        operationId: 'medicationRequestVersionHistory',
        summary: 'Get a specific MedicationRequest version',
        description: 'Retrieves a specific historical version of a MedicationRequest.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the MedicationRequest.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'versionId',
                in: 'path',
                required: true,
                description: 'Version identifier.',
                schema: new OA\Schema(type: 'integer', minimum: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historical MedicationRequest version retrieved.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(type: 'string', example: 'W/"1"')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Content-Location',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/MedicationRequest')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 404,
                description: 'MedicationRequest or version not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 410,
                description: 'The requested version represents a deleted resource.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Retrieve a specific MedicationRequest version.
     *
     * GET /MedicationRequest/{id}/_history/{versionId}
     */
    public function versionHistory(string $id, int $versionId)
    {
        $medicationRequest = FhirMedicationRequest::withTrashed()
            ->byFhirId($id)
            ->first();

        if (!$medicationRequest) {
            return FhirResponse::notFound('MedicationRequest', $id);
        }

        Gate::authorize('view', $medicationRequest);

        $version = $medicationRequest->history()
            ->where('version_id', $versionId)
            ->first();

        if (!$version) {
            return FhirResponse::notFound(
                'MedicationRequest',
                "{$id}/_history/{$versionId}"
            );
        }

        // A deleted version is retained in history but its resource
        // representation is not returned as a normal resource.
        if ($version->action === 'delete') {
            return FhirResponse::resource([
                'resourceType' => 'OperationOutcome',
                'issue' => [
                    [
                        'severity' => 'error',
                        'code' => 'deleted',
                        'diagnostics' => 'This MedicationRequest version represents a deleted resource.',
                    ],
                ],
            ], 410);
        }

        $bundle = $this->buildHistoryBundle(
            collect([$version]),
            1,
            request(),
            1,
            1
        );

        return FhirResponse::resource(
            $version->resource,
            200,
            [
                'ETag' => 'W/"' . $version->version_id . '"',
                'Last-Modified' => $version->created_at->toRfc7231String(),
                'Content-Location' => url(
                    "/api/fhir/r4/medication-request/{$id}/_history/{$version->version_id}"
                ),
            ]
        );
    }



    #[OA\Get(
        path: '/fhir/r4/medication-request/_history',
        operationId: 'medicationRequestTypeHistory',
        summary: 'Get MedicationRequest type history',
        description: 'Returns the history of MedicationRequest resources accessible to the authenticated user.',
        security: [['BearerAuth' => []]],
        tags: ['FHIR - MedicationRequest'],
        parameters: [
            new OA\Parameter(
                name: '_since',
                in: 'query',
                description: 'Only return versions recorded at or after this date and time.',
                schema: new OA\Schema(type: 'string', format: 'date-time')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                description: 'Maximum number of history entries to return. Maximum 100.',
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 20)
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                description: 'Page number.',
                schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'MedicationRequest type history returned successfully.',
                content: [
                    new OA\MediaType(
                        mediaType: 'application/fhir+json',
                        schema: new OA\Schema(ref: '#/components/schemas/Bundle')
                    )
                ]
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden.',
                content: new OA\JsonContent(ref: '#/components/schemas/OperationOutcome')
            )
        ]
    )]
    /**
     * Retrieve the version history of all MedicationRequests accessible
     * to the authenticated user.
     *
     * GET /MedicationRequest/_history
     */
    public function typeHistory(Request $request)
    {
        Gate::authorize('viewAny', FhirMedicationRequest::class);

        $query = FhirMedicationRequestHistory::query()
            ->with('medicationRequest');

        $user = $request->user();

        if (!$user->hasRole('admin')) {
            $practitioner = $user->practitioner;

            if (!$practitioner) {
                abort(403);
            }

            $query->whereHas(
                'medicationRequest',
                function (Builder $medicationQuery) use ($practitioner) {
                    $medicationQuery
                        ->where('practitioner_id', $practitioner->id)
                        ->whereHas(
                            'patient.activePractitioners',
                            function (Builder $practitionerQuery) use ($practitioner) {
                                $practitionerQuery->whereKey($practitioner->id);
                            }
                        );
                }
            );
        }

        if ($request->filled('_since')) {
            $query->where(
                'created_at',
                '>=',
                Carbon::parse($request->query('_since'))
            );
        }

        $count = min(
            max((int) $request->query('_count', 20), 1),
            100
        );

        $page = max((int) $request->query('_page', 1), 1);

        $total = (clone $query)->count();

        $versions = $query
            ->orderByDesc('created_at')
            ->orderByDesc('version_id')
            ->skip(($page - 1) * $count)
            ->take($count)
            ->get();

        return FhirResponse::resource(
            $this->buildHistoryBundle(
                $versions,
                $total,
                $request,
                $count,
                $page
            )
        );
    }

    /**
     * Construct a FHIR history Bundle.
     */
    protected function buildHistoryBundle(
        $versions,
        int $total,
        Request $request,
        int $count,
        int $page
    ): array {
        $entries = [];

        foreach ($versions as $version) {
            $resourceUrl = url(
                "/api/fhir/R4/MedicationRequest/{$version->fhir_id}"
            );

            $versionUrl = $resourceUrl
                . "/_history/{$version->version_id}";

            $method = match ($version->action) {
                'create' => 'POST',
                'update' => 'PUT',
                'delete' => 'DELETE',
                default => 'PUT',
            };

            $status = match ($version->action) {
                'create' => '201',
                'delete' => '204',
                default => '200',
            };

            $entry = [
                'fullUrl' => $resourceUrl,
                'request' => [
                    'method' => $method,
                    'url' => "MedicationRequest/{$version->fhir_id}",
                ],
                'response' => [
                    'status' => $status,
                    'location' => $versionUrl,
                    'etag' => 'W/"' . $version->version_id . '"',
                    'lastModified' => $version->created_at
                        ->toIso8601String(),
                ],
            ];

            // FHIR history entries for deletion do not contain a resource.
            if ($version->action !== 'delete') {
                $entry['resource'] = $version->resource;
            }

            $entries[] = $entry;
        }

        $bundle = [
            'resourceType' => 'Bundle',
            'type' => 'history',
            'total' => $total,
            'entry' => $entries,
            'link' => [
                [
                    'relation' => 'self',
                    'url' => $request->fullUrl(),
                ],
            ],
        ];

        if ($page > 1) {
            $query = $request->query();
            $query['_page'] = $page - 1;

            $bundle['link'][] = [
                'relation' => 'previous',
                'url' => $request->url() . '?' . http_build_query($query),
            ];
        }

        if (($page * $count) < $total) {
            $query = $request->query();
            $query['_page'] = $page + 1;

            $bundle['link'][] = [
                'relation' => 'next',
                'url' => $request->url() . '?' . http_build_query($query),
            ];
        }

        return $bundle;
    }
}
