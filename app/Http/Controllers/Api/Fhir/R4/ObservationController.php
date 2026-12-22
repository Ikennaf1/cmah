<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirObservation;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Services\Fhir\R4\ObservationService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class ObservationController extends Controller
{
    public function __construct(
        protected ObservationService $service,
        protected FhirPractitionerPatientService $assignments
    ) {}

    /**
     * Search Observations.
     */
    #[OA\Get(
        path: '/fhir/r4/observation',
        operationId: 'searchObservations',
        tags: ['FHIR - Observation'],
        summary: 'Search Observations',
        description: 'Search FHIR R4 Observation resources.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: '_id',
                in: 'query',
                required: false,
                description: 'FHIR logical ID of the Observation.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'patient',
                in: 'query',
                required: false,
                description: 'Patient subject reference. Accepts a Patient logical ID or Patient/{id}.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'subject',
                in: 'query',
                required: false,
                description: 'Subject reference.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'code',
                in: 'query',
                required: false,
                description: 'Observation code. Supports code or system|code.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'category',
                in: 'query',
                required: false,
                description: 'Observation category code.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                description: 'Observation status.',
                schema: new OA\Schema(
                    type: 'string',
                    enum: [
                        'registered',
                        'preliminary',
                        'final',
                        'amended',
                        'corrected',
                        'cancelled',
                        'entered-in-error',
                        'unknown'
                    ]
                )
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                description: 'Maximum number of results. Defaults to 20; maximum 100.',
                schema: new OA\Schema(
                    type: 'integer',
                    default: 20,
                    minimum: 1,
                    maximum: 100
                )
            ),
            new OA\Parameter(
                name: '_offset',
                in: 'query',
                required: false,
                description: 'Custom zero-based pagination offset.',
                schema: new OA\Schema(
                    type: 'integer',
                    default: 0,
                    minimum: 0
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Observation search results.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Access forbidden.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Unexpected server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', FhirObservation::class);

        $user = $request->user();

        $query = FhirObservation::query();

        /*
         * Access rules:
         * - Admin and super-admin: all Observations.
         * - Doctor and nurse: all Observations.
         * - Other linked practitioners: assigned patients only.
         */

        $isAdmin = $user->hasAnyRole([
            'admin',
            'super-admin',
        ]);

        $isDoctorOrNurse = $user->hasAnyRole([
            'doctor',
            'nurse',
        ]);

        if (!$isAdmin && !$isDoctorOrNurse) {
            $practitioner = $user->practitioner;

            if (!$practitioner) {
                return FhirResponse::forbidden();
            }

            $patientIds = $this->assignments
                ->assignedPatientFhirIds($practitioner);

            $references = array_map(
                fn ($id) => 'Patient/' . $id,
                $patientIds
            );

            $query->whereIn(
                'resource->subject->reference',
                $references
            );
        }

        // Pagination.
        $count = max(
            1,
            min((int) $request->query('_count', 20), 100)
        );

        $offset = max(
            0,
            (int) $request->query('_offset', 0)
        );

        // FHIR logical ID.
        if ($id = $request->query('_id')) {
            $query->where('fhir_id', $id);
        }

        // Observation status.
        if ($status = $request->query('status')) {
            $query->where(
                'resource->status',
                $status
            );
        }

        // Patient search: Patient/{id} or {id}.
        if ($patient = $request->query('patient')) {
            $patientId = preg_replace(
                '/^Patient\//',
                '',
                $patient
            );

            $query->where(
                'resource->subject->reference',
                'Patient/' . $patientId
            );
        }

        // Subject search.
        if ($subject = $request->query('subject')) {
            $query->where(
                'resource->subject->reference',
                $subject
            );
        }

        // Observation code token search.
        if ($code = $request->query('code')) {
            $this->applyTokenSearch(
                $query,
                'resource->code->coding',
                $code
            );
        }

        // Observation category token search.
        if ($category = $request->query('category')) {
            $this->applyTokenSearch(
                $query,
                'resource->category',
                $category,
                true
            );
        }

        // Count matching records before pagination.
        $total = (clone $query)->count();

        // Retrieve requested page.
        $observations = $query
            ->orderBy('created_at')
            ->orderBy('id')
            ->offset($offset)
            ->limit($count)
            ->get();

        $baseUrl = url('/api/fhir/R4/Observation');

        $queryParameters = $request->query();

        $selfUrl = $baseUrl . '?' . http_build_query(
            $queryParameters
        );

        $links = [
            [
                'relation' => 'self',
                'url' => $selfUrl,
            ],
        ];

        // Next page.
        if ($offset + $count < $total) {
            $nextParameters = array_merge(
                $queryParameters,
                [
                    '_offset' => $offset + $count,
                    '_count' => $count,
                ]
            );

            $links[] = [
                'relation' => 'next',
                'url' => $baseUrl . '?' . http_build_query(
                    $nextParameters
                ),
            ];
        }

        // Previous page.
        if ($offset > 0) {
            $previousParameters = array_merge(
                $queryParameters,
                [
                    '_offset' => max(0, $offset - $count),
                    '_count' => $count,
                ]
            );

            $links[] = [
                'relation' => 'previous',
                'url' => $baseUrl . '?' . http_build_query(
                    $previousParameters
                ),
            ];
        }

        // Build FHIR Bundle entries.
        $entries = $observations->map(
            function ($observation) {
                return [
                    'fullUrl' => url(
                        '/api/fhir/R4/Observation/' .
                        $observation->fhir_id
                    ),
                    'resource' => $observation->resource,
                    'search' => [
                        'mode' => 'match',
                    ],
                ];
            }
        )->all();

        $bundle = [
            'resourceType' => 'Bundle',
            'id' => (string) Str::uuid(),
            'type' => 'searchset',
            'total' => $total,
            'link' => $links,
            'entry' => $entries,
        ];

        return FhirResponse::resource($bundle);
    }

    /**
     * Apply a FHIR token search to a JSON coding collection.
     *
     * Supports:
     * - code
     * - system|code
     */
    protected function applyTokenSearch(
        Builder $query,
        string $jsonPath,
        string $token,
        bool $category = false
    ): void {
        $parts = explode('|', $token, 2);

        $coding = [];

        if (count($parts) === 2) {
            $coding['system'] = $parts[0];
            $coding['code'] = $parts[1];
        } else {
            $coding['code'] = $parts[0];
        }

        if ($category) {
            $query->whereJsonContains(
                $jsonPath,
                [
                    'coding' => [$coding],
                ]
            );

            return;
        }

        $query->whereJsonContains(
            $jsonPath,
            [$coding]
        );
    }

    /**
     * Create an Observation.
     */
    #[OA\Post(
        path: '/fhir/r4/observation',
        operationId: 'createObservation',
        tags: ['FHIR - Observation'],
        summary: 'Create an Observation',
        description: 'Creates a new FHIR R4 Observation resource.',
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Observation'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Observation successfully created.',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'URL of the created Observation.',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'ETag',
                        description: 'Resource version identifier.',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification date.',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Observation'
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Access forbidden.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Observation validation failed.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Unexpected server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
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
            [FhirObservation::class, $patient]
        );

        $observation = $this->service->create(
            $request->all()
        );

        return FhirResponse::resource(
            $observation->resource,
            201,
            [
                'Location' => url(
                    '/api/fhir/r4/observation/' .
                    $observation->fhir_id
                ),
                'ETag' => 'W/"' .
                    $observation->version_id . '"',
                'Last-Modified' => $observation
                    ->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Retrieve an Observation.
     */
    #[OA\Get(
        path: '/fhir/r4/observation/{id}',
        operationId: 'getObservation',
        tags: ['FHIR - Observation'],
        summary: 'Retrieve an Observation',
        description: 'Retrieves an Observation by its FHIR logical ID.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the Observation.',
                schema: new OA\Schema(
                    type: 'string',
                    maxLength: 64
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Observation successfully retrieved.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        description: 'Resource version identifier.',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification date.',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Observation'
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Access forbidden.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Observation not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Unexpected server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function show(string $id)
    {
        $observation = $this->service->find($id);

        $this->authorize('view', $observation);

        return FhirResponse::resource(
            $observation->resource,
            200,
            [
                'ETag' => 'W/"' .
                    $observation->version_id . '"',
                'Last-Modified' => $observation
                    ->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Replace an Observation.
     */
    #[OA\Put(
        path: '/fhir/r4/observation/{id}',
        operationId: 'updateObservation',
        tags: ['FHIR - Observation'],
        summary: 'Update an Observation',
        description: 'Replaces an existing Observation resource.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the Observation.',
                schema: new OA\Schema(
                    type: 'string',
                    maxLength: 64
                )
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Observation'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Observation successfully updated.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        description: 'Updated resource version identifier.',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification date.',
                        schema: new OA\Schema(type: 'string')
                    )
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Observation'
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Access forbidden.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Observation not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Observation validation failed.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Unexpected server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function update(Request $request, string $id)
    {
        $observation = $this->service->find($id);

        $this->authorize('update', $observation);

        $oldReference = data_get(
            $observation->resource,
            'subject.reference'
        );

        $newReference = data_get(
            $request->all(),
            'subject.reference'
        );

        $oldPatient = $this->assignments->patientFromReference(
            $oldReference
        );

        $newPatient = $this->assignments->patientFromReference(
            $newReference
        );

        /*
         * An Observation must remain associated with
         * the same Patient when it is updated.
         */
        if (
            !$oldPatient ||
            !$newPatient ||
            $oldPatient->id !== $newPatient->id
        ) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'An Observation cannot be moved to another Patient.',
                ],
            ]);
        }

        $this->authorize(
            'create',
            [FhirObservation::class, $newPatient]
        );

        $observation = $this->service->update(
            $id,
            $request->all()
        );

        return FhirResponse::resource(
            $observation->resource,
            200,
            [
                'ETag' => 'W/"' .
                    $observation->version_id . '"',
                'Last-Modified' => $observation
                    ->updated_at
                    ->toRfc7231String(),
            ]
        );
    }

    /**
     * Delete an Observation.
     */
    #[OA\Delete(
        path: '/fhir/r4/observation/{id}',
        operationId: 'deleteObservation',
        tags: ['FHIR - Observation'],
        summary: 'Delete an Observation',
        description: 'Soft-deletes an Observation resource.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the Observation.',
                schema: new OA\Schema(
                    type: 'string',
                    maxLength: 64
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Observation successfully deleted.'
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Access forbidden.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Observation not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Unexpected server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function destroy(string $id)
    {
        $observation = $this->service->find($id);

        $this->authorize('delete', $observation);

        $this->service->delete($id);

        return response()->noContent();
    }
}
