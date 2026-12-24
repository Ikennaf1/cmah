<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Exceptions\FhirVersionConflictException;
use App\Models\FhirCondition;
use App\Models\FhirEncounter;
use App\Services\Fhir\R4\ConditionService;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenApi\Attributes as OA;
use App\Models\FhirConditionHistory;
use DateTimeImmutable;
use Exception;

class ConditionController extends Controller
{
    public function __construct(
        protected ConditionService $service,
        protected FhirPractitionerPatientService $assignments
    ) {}


    #[OA\Get(
        path: '/fhir/r4/condition',
        operationId: 'searchConditions',
        tags: ['FHIR - Condition'],
        summary: 'Search Conditions',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'patient',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string'),
                description: 'Patient reference'
            ),
            new OA\Parameter(
                name: 'subject',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string'),
                description: 'Subject reference'
            ),
            new OA\Parameter(
                name: 'encounter',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'clinical-status',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'verification-status',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'category',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'code',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string'),
                description: 'Token search: system|code or code'
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 20)
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Condition search results',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'resourceType',
                            type: 'string',
                            example: 'Bundle'
                        ),
                        new OA\Property(
                            property: 'type',
                            type: 'string',
                            example: 'searchset'
                        ),
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(
                            property: 'entry',
                            type: 'array',
                            items: new OA\Items(type: 'object')
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required'
            ),
            new OA\Response(
                response: 403,
                description: 'Not authorized'
            ),
        ]
    )]
    /**
     * Search and list Conditions.
     *
     * Supported parameters:
     * patient, subject, encounter, clinical-status,
     * verification-status, category, code, _count, _page.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', FhirCondition::class);

        $query = FhirCondition::query()->with('patient');

        $user = $request->user();

        // Admins, Super Admins, Doctors and Nurses can see all Conditions.
        if (! $user->hasAnyRole([
            'admin',
            'super-admin',
            'doctor',
            'nurse',
        ])) {
            $practitioner = $user->practitioner;

            if (! $practitioner) {
                return FhirResponse::forbidden();
            }

            // Other practitioners can only see Conditions
            // belonging to their actively assigned Patients.
            $query->whereHas(
                'patient.activePractitioners',
                function ($q) use ($practitioner) {
                    $q->where(
                        'fhir_practitioners.id',
                        $practitioner->id
                    );
                }
            );
        }

        // Patient / Subject search.
        $patientReference = $request->query('patient')
            ?? $request->query('subject');

        if ($patientReference !== null) {
            $patient = $this->assignments->patientFromReference(
                $patientReference
            );

            if (! $patient) {
                return FhirResponse::validationErrors([
                    'patient' => [
                        'A valid Patient reference is required.'
                    ]
                ], 400);
            }

            $query->where('patient_id', $patient->id);
        }

        // Encounter search.
        if ($request->filled('encounter')) {
            $encounter = $this->resolveEncounterReference(
                $request->query('encounter')
            );

            if (! $encounter) {
                return FhirResponse::validationErrors([
                    'encounter' => [
                        'A valid Encounter reference is required.'
                    ]
                ], 400);
            }

            $query->where('encounter_id', $encounter->id);
        }

        // Fetch the database-filtered records.
        $conditions = $query->orderByDesc('updated_at')->get();

        // Apply token-based searches.
        $tokenFilters = [
            'clinical-status' => 'clinicalStatus',
            'verification-status' => 'verificationStatus',
            'category' => 'category',
            'code' => 'code',
        ];

        foreach ($tokenFilters as $parameter => $resourcePath) {
            if ($request->filled($parameter)) {
                $searchValue = $request->query($parameter);

                $conditions = $conditions->filter(
                    fn ($condition) => $this->matchesToken(
                        $condition->resource,
                        $resourcePath,
                        $searchValue
                    )
                );
            }
        }

        $conditions = $conditions->values();

        // Pagination.
        $count = (int) $request->query('_count', 20);
        $page = (int) $request->query('_page', 1);

        if ($count < 1 || $count > 100) {
            return FhirResponse::validationErrors([
                '_count' => [
                    '_count must be between 1 and 100.'
                ]
            ]);
        }

        if ($page < 1) {
            return FhirResponse::validationErrors([
                '_page' => [
                    '_page must be greater than zero.'
                ]
            ]);
        }

        $total = $conditions->count();

        $pageConditions = $conditions
            ->forPage($page, $count)
            ->values();

        $entries = $pageConditions->map(function ($condition) {
            return [
                'fullUrl' => url(
                    "/api/fhir/R4/Condition/{$condition->fhir_id}"
                ),
                'resource' => $condition->resource,
                'search' => [
                    'mode' => 'match',
                ],
            ];
        })->all();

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

        if ($page > 1) {
            $bundle['link'][] = [
                'relation' => 'previous',
                'url' => $request->fullUrlWithQuery([
                    '_page' => $page - 1,
                ]),
            ];
        }

        if (($page * $count) < $total) {
            $bundle['link'][] = [
                'relation' => 'next',
                'url' => $request->fullUrlWithQuery([
                    '_page' => $page + 1,
                ]),
            ];
        }

        return FhirResponse::resource($bundle);
    }

    
    #[OA\Post(
        path: '/fhir/r4/condition',
        operationId: 'createCondition',
        summary: 'Create a Condition',
        description: 'Creates a new FHIR R4 Condition resource for a Patient.',
        tags: ['FHIR - Condition'],
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Condition'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Condition created successfully',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'URL of the created Condition resource',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'ETag',
                        description: 'Version identifier',
                        schema: new OA\Schema(type: 'string', example: 'W/"1"')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification date',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Condition'
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Authentication required',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Not authorized to create this Condition',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Create a Condition.
     */
    public function store(Request $request)
    {
        $resource = $request->all();

        // Resolve the Patient reference.
        $patient = $this->assignments->patientFromReference(
            data_get($resource, 'subject.reference')
        );

        if (! $patient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.'
                ]
            ]);
        }

        // Authorization is based on the Patient.
        $this->authorize('create', [
            FhirCondition::class,
            $patient,
        ]);

        // Resolve the optional Encounter reference.
        $encounter = null;

        if (data_get($resource, 'encounter.reference')) {
            $encounter = $this->resolveEncounterReference(
                data_get($resource, 'encounter.reference')
            );

            if (! $encounter) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'A valid Encounter reference is required.'
                    ]
                ]);
            }

            if ($encounter->patient_id !== $patient->id) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The Encounter must belong to the specified Patient.'
                    ]
                ]);
            }
        }

        try {
            $condition = $this->service->create(
                $resource,
                $patient,
                $encounter,
                $request->user()
            );
        } catch (InvalidArgumentException $e) {
            return FhirResponse::validationErrors([
                'encounter.reference' => [$e->getMessage()]
            ]);
        }

        return FhirResponse::resource(
            $condition->resource,
            201,
            [
                'Location' => url(
                    "/api/fhir/R4/Condition/{$condition->fhir_id}/_history/1"
                ),
                'ETag' => 'W/"1"',
                'Last-Modified' => $condition->updated_at->toRfc7231String(),
            ]
        );
    }


    #[OA\Get(
        path: '/fhir/r4/condition/{id}',
        operationId: 'readCondition',
        tags: ['FHIR - Condition'],
        summary: 'Read a Condition',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Condition resource',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Condition'
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Condition not found'),
        ]
    )]
    /**
     * Retrieve a Condition by FHIR logical ID.
     */
    public function show(string $id)
    {
        $condition = FhirCondition::where('fhir_id', $id)->first();

        if (! $condition) {
            return FhirResponse::notFound(
                'The requested Condition was not found.'
            );
        }

        $this->authorize('view', $condition);

        return FhirResponse::resource(
            $condition->resource,
            200,
            [
                'ETag' => 'W/"' . $condition->version_id . '"',
                'Last-Modified' => $condition->updated_at->toRfc7231String(),
            ]
        );
    }


    #[OA\Put(
        path: '/fhir/r4/condition/{id}',
        operationId: 'updateCondition',
        tags: ['FHIR - Condition'],
        summary: 'Update a Condition',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'If-Match',
                in: 'header',
                required: true,
                description: 'Expected resource version, e.g. W/"1"',
                schema: new OA\Schema(type: 'string', example: 'W/"1"')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Condition'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Condition updated',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Condition'
                )
            ),
            new OA\Response(response: 400, description: 'Missing or invalid If-Match'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Condition not found'),
            new OA\Response(
                response: 412,
                description: 'Version conflict',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Update a Condition using optimistic concurrency control.
     */
    public function update(Request $request, string $id)
    {
        $condition = FhirCondition::where('fhir_id', $id)->first();

        if (! $condition) {
            return FhirResponse::notFound(
                'The requested Condition was not found.'
            );
        }

        $this->authorize('update', $condition);

        // Require If-Match.
        $ifMatch = trim($request->header('If-Match', ''));

        if ($ifMatch === '') {
            return FhirResponse::operationOutcome(
                'error',
                'required',
                'The If-Match header is required for Condition updates.',
                400
            );
        }

        if (! preg_match('/^W\/"([1-9][0-9]*)"$/', $ifMatch, $matches)) {
            return FhirResponse::operationOutcome(
                'error',
                'invalid',
                'The If-Match header must contain a valid weak ETag, e.g. W/"1".',
                400
            );
        }

        $expectedVersion = (int) $matches[1];

        $resource = $request->all();

        // Prevent updating a different logical resource.
        if (
            isset($resource['id']) &&
            $resource['id'] !== $condition->fhir_id
        ) {
            return FhirResponse::validationErrors([
                'id' => [
                    'The resource ID must match the ID in the request URL.'
                ]
            ]);
        }

        // The Patient association cannot be changed.
        $patient = $this->assignments->patientFromReference(
            data_get($resource, 'subject.reference')
        );

        if (! $patient) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A valid Patient reference is required.'
                ]
            ]);
        }

        if ($patient->id !== $condition->patient_id) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'A Condition cannot be moved to another Patient.'
                ]
            ]);
        }

        // Resolve the optional Encounter reference.
        $encounter = null;

        if (data_get($resource, 'encounter.reference')) {
            $encounter = $this->resolveEncounterReference(
                data_get($resource, 'encounter.reference')
            );

            if (! $encounter) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'A valid Encounter reference is required.'
                    ]
                ]);
            }

            if ($encounter->patient_id !== $condition->patient_id) {
                return FhirResponse::validationErrors([
                    'encounter.reference' => [
                        'The Encounter must belong to the Condition Patient.'
                    ]
                ]);
            }
        }

        try {
            $condition = $this->service->update(
                $condition,
                $resource,
                $expectedVersion,
                $encounter,
                $request->user()
            );
        } catch (FhirVersionConflictException $e) {
            return FhirResponse::operationOutcome(
                'error',
                'conflict',
                $e->getMessage(),
                412
            );
        } catch (InvalidArgumentException $e) {
            return FhirResponse::validationErrors([
                'encounter.reference' => [$e->getMessage()]
            ]);
        }

        return FhirResponse::resource(
            $condition->resource,
            200,
            [
                'ETag' => 'W/"' . $condition->version_id . '"',
                'Last-Modified' => $condition->updated_at->toRfc7231String(),
            ]
        );
    }


    #[OA\Delete(
        path: '/fhir/r4/condition/{id}',
        operationId: 'deleteCondition',
        tags: ['FHIR - Condition'],
        summary: 'Delete a Condition',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Condition deleted'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Condition not found'),
        ]
    )]
    /**
     * Soft-delete a Condition.
     */
    public function destroy(Request $request, string $id)
    {
        $condition = FhirCondition::where('fhir_id', $id)->first();

        if (! $condition) {
            return FhirResponse::notFound(
                'The requested Condition was not found.'
            );
        }

        $this->authorize('delete', $condition);

        $this->service->delete(
            $condition,
            $request->user()
        );

        return response()->noContent();
    }

    /**
     * Resolve an Encounter reference.
     *
     * Supports:
     * Encounter/{id}
     * https://example.com/fhir/Encounter/{id}
     */
    protected function resolveEncounterReference(
        ?string $reference
    ): ?FhirEncounter {
        if (! $reference) {
            return null;
        }

        if (! preg_match(
            '~(?:^|/)Encounter/([^/]+)$~',
            $reference,
            $matches
        )) {
            return null;
        }

        return FhirEncounter::where(
            'fhir_id',
            $matches[1]
        )->first();
    }

    /**
     * Match a FHIR token search parameter.
     *
     * Supports:
     * code
     * system|code
     * |code
     * system|
     */
    protected function matchesToken(
        array $resource,
        string $path,
        string $search
    ): bool {
        $parts = explode('|', $search, 2);

        $system = count($parts) === 2 ? $parts[0] : null;
        $code = count($parts) === 2 ? $parts[1] : $parts[0];

        $value = data_get($resource, $path);

        if (! $value) {
            return false;
        }

        // CodeableConcept or an array of CodeableConcepts.
        $concepts = array_is_list($value) ? $value : [$value];

        foreach ($concepts as $concept) {
            foreach (data_get($concept, 'coding', []) as $coding) {
                $systemMatches = $system === null
                    || $system === ''
                    || data_get($coding, 'system') === $system;

                $codeMatches = $code === ''
                    || data_get($coding, 'code') === $code;

                if ($systemMatches && $codeMatches) {
                    return true;
                }
            }
        }

        return false;
    }


    /*
    ----------------------------
    |--- HISTORY ENDPOINTS --- |
    ----------------------------
    */

    #[OA\Get(
        path: '/fhir/r4/condition/{id}/_history',
        operationId: 'conditionHistory',
        tags: ['FHIR - Condition'],
        summary: 'Retrieve Condition version history',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: '_since',
                in: 'query',
                required: false,
                description: 'Only include versions recorded on or after this instant',
                schema: new OA\Schema(type: 'string', format: 'date-time')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Condition history Bundle',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'resourceType', type: 'string', example: 'Bundle'),
                        new OA\Property(property: 'type', type: 'string', example: 'history'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(
                            property: 'entry',
                            type: 'array',
                            items: new OA\Items(type: 'object')
                        ),
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Invalid history parameters'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Condition not found'),
        ]
    )]
    /**
     * Retrieve the version history of a Condition.
     */
    public function history(Request $request, string $id)
    {
        $condition = FhirCondition::withTrashed()
            ->where('fhir_id', $id)
            ->first();

        if (! $condition) {
            return FhirResponse::notFound(
                'The requested Condition was not found.'
            );
        }

        $this->authorize('view', $condition);

        $parameters = $this->historyParameters($request);

        if ($parameters instanceof \Illuminate\Http\JsonResponse) {
            return $parameters;
        }

        [$count, $page, $since] = $parameters;

        $query = $condition->history();

        if ($since) {
            $query->where('created_at', '>=', $since);
        }

        $histories = $query
            ->orderByDesc('version_id')
            ->get();

        return $this->historyBundle(
            $request,
            $histories,
            $count,
            $page
        );
    }


    #[OA\Get(
        path: '/fhir/r4/condition/{id}/_history/{versionId}',
        operationId: 'readConditionVersion',
        tags: ['FHIR - Condition'],
        summary: 'Retrieve a specific Condition version',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'versionId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', minimum: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historical Condition resource',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Condition'
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Version not found'),
            new OA\Response(
                response: 410,
                description: 'This resource version was deleted',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Retrieve a specific version of a Condition.
     */
    public function versionHistory(string $id, int $versionId)
    {
        $condition = FhirCondition::withTrashed()
            ->where('fhir_id', $id)
            ->first();

        if (! $condition) {
            return FhirResponse::notFound(
                'The requested Condition was not found.'
            );
        }

        $this->authorize('view', $condition);

        $history = $condition->history()
            ->where('version_id', $versionId)
            ->first();

        if (! $history) {
            return FhirResponse::notFound(
                'The requested Condition version was not found.'
            );
        }

        // A deleted version cannot be returned as a normal resource.
        if ($history->action === 'delete') {
            return FhirResponse::operationOutcome(
                'error',
                'deleted',
                'This version of the Condition was deleted.',
                410
            );
        }

        return FhirResponse::resource(
            $history->resource,
            200,
            [
                'ETag' => 'W/"' . $history->version_id . '"',
                'Last-Modified' => $history->created_at->toRfc7231String(),
                'Content-Location' => url(
                    "/api/fhir/R4/Condition/{$id}/_history/{$history->version_id}"
                ),
            ]
        );
    }


    #[OA\Get(
        path: '/fhir/r4/condition/_history',
        operationId: 'conditionTypeHistory',
        tags: ['FHIR - Condition'],
        summary: 'Retrieve history across Conditions',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: '_since',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date-time')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Condition type history Bundle',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'resourceType', type: 'string', example: 'Bundle'),
                        new OA\Property(property: 'type', type: 'string', example: 'history'),
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(
                            property: 'entry',
                            type: 'array',
                            items: new OA\Items(type: 'object')
                        ),
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Invalid history parameters'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
        ]
    )]
    /**
     * Retrieve history across Conditions.
     */
    public function typeHistory(Request $request)
    {
        $this->authorize('viewAny', FhirCondition::class);

        // Validate _since, _count and _page.
        $parameters = $this->historyParameters($request);

        if ($parameters instanceof \Illuminate\Http\JsonResponse) {
            return $parameters;
        }

        [$count, $page, $since] = $parameters;

        $user = $request->user();

        // Start with all Condition history records.
        $query = FhirConditionHistory::query()
            ->whereHas('condition', function ($conditionQuery) {
                $conditionQuery->withTrashed();
            });

        // Practitioners can only access history belonging to
        // Patients currently assigned to them.
        if (! $user->hasAnyRole([
            'admin',
            'super-admin',
            'doctor',
            'nurse',
        ])) {
            $practitioner = $user->practitioner;

            if (! $practitioner) {
                return FhirResponse::forbidden();
            }

            $query->whereHas(
                'condition',
                function ($conditionQuery) use ($practitioner) {
                    $conditionQuery
                        ->withTrashed()
                        ->whereHas(
                            'patient.activePractitioners',
                            function ($practitionerQuery) use ($practitioner) {
                                $practitionerQuery->where(
                                    'fhir_practitioners.id',
                                    $practitioner->id
                                );
                            }
                        );
                }
            );
        }

        // Filter by the requested date/time.
        if ($since) {
            $query->where('created_at', '>=', $since);
        }

        // Retrieve history records in reverse chronological order.
        $histories = $query
            ->orderByDesc('created_at')
            ->orderByDesc('version_id')
            ->get();

        // Build and return the FHIR history Bundle.
        return $this->historyBundle(
            $request,
            $histories,
            $count,
            $page
        );
    }


    /**
     * Validate history request parameters.
     *
     * @return array|\Illuminate\Http\JsonResponse
     */
    protected function historyParameters(Request $request)
    {
        $count = filter_var(
            $request->query('_count', 20),
            FILTER_VALIDATE_INT
        );

        $page = filter_var(
            $request->query('_page', 1),
            FILTER_VALIDATE_INT
        );

        if ($count === false || $count < 1 || $count > 100) {
            return FhirResponse::validationErrors([
                '_count' => [
                    '_count must be an integer between 1 and 100.'
                ]
            ]);
        }

        if ($page === false || $page < 1) {
            return FhirResponse::validationErrors([
                '_page' => [
                    '_page must be a positive integer.'
                ]
            ]);
        }

        $since = null;

        if ($request->filled('_since')) {
            $value = $request->query('_since');

            // FHIR instant requires a timezone.
            $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/';

            if (! preg_match($pattern, $value)) {
                return FhirResponse::validationErrors([
                    '_since' => [
                        '_since must be a valid FHIR instant with a timezone.'
                    ]
                ]);
            }

            try {
                $since = new DateTimeImmutable($value);
            } catch (Exception $e) {
                return FhirResponse::validationErrors([
                    '_since' => [
                        '_since must be a valid date-time.'
                    ]
                ]);
            }
        }

        return [$count, $page, $since];
    }

    /**
     * Build a FHIR history Bundle.
     */
    protected function historyBundle(
        Request $request,
        $histories,
        int $count,
        int $page
    ) {
        $total = $histories->count();

        $pageHistories = $histories
            ->forPage($page, $count)
            ->values();

        $entries = $pageHistories->map(function ($history) {
            $id = $history->fhir_id;
            $version = $history->version_id;

            $entry = [
                'fullUrl' => url(
                    "/api/fhir/R4/Condition/{$id}"
                ),
                'request' => [
                    'method' => match ($history->action) {
                        'create' => 'POST',
                        'delete' => 'DELETE',
                        default => 'PUT',
                    },
                    'url' => "Condition/{$id}",
                ],
                'response' => [
                    'status' => match ($history->action) {
                        'create' => '201 Created',
                        'delete' => '204 No Content',
                        default => '200 OK',
                    },
                    'etag' => 'W/"' . $version . '"',
                    'lastModified' => $history->created_at->toIso8601String(),
                    'location' => "Condition/{$id}/_history/{$version}",
                ],
            ];

            // Deleted entries contain no resource.
            if ($history->action !== 'delete') {
                $entry['resource'] = $history->resource;
            }

            return $entry;
        })->all();

        $bundle = [
            'resourceType' => 'Bundle',
            'type' => 'history',
            'timestamp' => now()->toIso8601String(),
            'total' => $total,
            'link' => [
                [
                    'relation' => 'self',
                    'url' => $request->fullUrl(),
                ],
            ],
            'entry' => $entries,
        ];

        if ($page > 1) {
            $bundle['link'][] = [
                'relation' => 'previous',
                'url' => $request->fullUrlWithQuery([
                    '_page' => $page - 1,
                ]),
            ];
        }

        if (($page * $count) < $total) {
            $bundle['link'][] = [
                'relation' => 'next',
                'url' => $request->fullUrlWithQuery([
                    '_page' => $page + 1,
                ]),
            ];
        }

        return FhirResponse::resource($bundle);
    }
}
