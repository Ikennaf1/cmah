<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirEncounter;
use App\Services\Fhir\R4\EncounterService;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use App\Models\FhirEncounterHistory;
use Illuminate\Support\Facades\Gate;
use App\Exceptions\FhirVersionConflictException;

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
        tags: ['FHIR - Encounter'],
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
        // Practitioners can also search Encounters.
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
        tags: ['FHIR - Encounter'],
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
        tags: ['FHIR - Encounter'],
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
                'Last-Modified' => $encounter->updated_at->toRfc7231String(),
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
        tags: ['FHIR - Encounter'],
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
                description: 'Current Encounter version ETag. Example: W/"3". Required to prevent stale updates.',
                schema: new OA\Schema(
                    type: 'string',
                    pattern: '^W/"[1-9][0-9]*"$',
                    example: 'W/"3"'
                )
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
            new OA\Response(response: 400, description: 'Missing or invalid If-Match header'),
            new OA\Response(response: 412, description: 'Version conflict. The Encounter has been modified since it was retrieved.'),
        ]
    )]
    
    public function update(Request $request, string $id)
    {
        // Retrieve the Encounter.
        $encounter = FhirEncounter::byFhirId($id)->firstOrFail();

        // Check whether the authenticated user can update it.
        Gate::authorize('update', $encounter);

        // Require the If-Match header.
        $ifMatch = $request->header('If-Match');

        if (!$ifMatch) {
            return FhirResponse::operationOutcome(
                'error',
                'required',
                'The If-Match header is required for Encounter updates.',
                400
            );
        }

        // Accept the FHIR weak ETag format: W/"3".
        if (!preg_match('/^W\/"([1-9][0-9]*)"$/D', trim($ifMatch), $matches)) {
            return FhirResponse::operationOutcome(
                'error',
                'invalid',
                'Invalid If-Match header. Expected format: W/"versionId".',
                400
            );
        }

        $expectedVersion = (int) $matches[1];

        // If the body includes an ID, it must match the URL ID.
        $submittedId = data_get($request->all(), 'id');

        if ($submittedId !== null && $submittedId !== $encounter->fhir_id) {
            return FhirResponse::operationOutcome(
                'error',
                'invalid',
                'The Encounter resource ID must match the ID in the request URL.',
                400,
                'id'
            );
        }

        // Resolve and validate the Patient reference.
        $patient = $this->assignments->patientFromReference(
            data_get($request->all(), 'subject.reference')
        );

        if (!$patient || $patient->id !== $encounter->patient_id) {
            return FhirResponse::validationErrors([
                'subject.reference' => [
                    'The Encounter must reference its originally associated Patient.'
                ]
            ]);
        }

        try {
            $updated = $this->service->update(
                $encounter,
                $request->all(),
                $expectedVersion,
                $request->user()
            );
        } catch (FhirVersionConflictException $exception) {
            return FhirResponse::operationOutcome(
                'error',
                'conflict',
                $exception->getMessage(),
                412
            );
        }

        return FhirResponse::resource(
            $updated->resource,
            200,
            [
                'ETag' => 'W/"' . $updated->version_id . '"',
                'Last-Modified' => $updated->updated_at->toRfc7231String(),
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
        tags: ['FHIR - Encounter'],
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


    #[OA\Get(
        path: '/fhir/r4/encounter/{id}/_history',
        operationId: 'encounterInstanceHistory',
        summary: 'Get Encounter version history',
        description: 'Returns the version history of a specific Encounter as a FHIR history Bundle.',
        tags: ['FHIR - Encounter'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the Encounter',
                schema: new OA\Schema(type: 'string', format: 'uuid')
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                description: 'Maximum number of history entries to return (1-100)',
                schema: new OA\Schema(type: 'integer', default: 20, minimum: 1, maximum: 100)
            ),
            new OA\Parameter(
                name: '_since',
                in: 'query',
                required: false,
                description: 'Only return history entries recorded since this instant',
                schema: new OA\Schema(type: 'string', format: 'date-time')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Encounter history Bundle',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Encounter not found')
        ]
    )]
    /**
     * GET /Encounter/{id}/_history
     *
     * Returns the version history of a single Encounter.
     */
    public function history(string $id, Request $request)
    {
        if ($invalid = $this->validateHistoryParameters($request)) {
            return $invalid;
        }

        $encounter = FhirEncounter::withTrashed()
            ->byFhirId($id)
            ->firstOrFail();

        Gate::authorize('view', $encounter);

        $count = (int) $request->query('_count', 20);

        $query = FhirEncounterHistory::where(
            'encounter_id',
            $encounter->id
        )->orderByDesc('version_id');

        if ($since = $request->query('_since')) {
            $query->where('created_at', '>=', $since);
        }

        $histories = $query
            ->paginate($count)
            ->withQueryString();

        return $this->historyBundle($histories, $request);
    }


    #[OA\Get(
        path: '/fhir/r4/encounter/{id}/_history/{versionId}',
        operationId: 'encounterVersionRead',
        summary: 'Get a specific Encounter version',
        description: 'Returns a specific historical version of an Encounter.',
        tags: ['FHIR - Encounter'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR logical ID of the Encounter',
                schema: new OA\Schema(type: 'string', format: 'uuid')
            ),
            new OA\Parameter(
                name: 'versionId',
                in: 'path',
                required: true,
                description: 'Version ID of the Encounter',
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historical Encounter resource',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Encounter'
                ),
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        description: 'Version identifier',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Date the version was recorded',
                        schema: new OA\Schema(type: 'string')
                    )
                ]
            ),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized'),
            new OA\Response(response: 404, description: 'Encounter or version not found'),
            new OA\Response(response: 410, description: 'Version represents a deleted Encounter')
        ]
    )]
    /**
     * GET /Encounter/{id}/_history/{versionId}
     *
     * Returns one specific historical version of an Encounter.
     */
    public function versionHistory(
        string $id,
        string $versionId
    ) {
        $encounter = FhirEncounter::withTrashed()
            ->byFhirId($id)
            ->firstOrFail();

        Gate::authorize('view', $encounter);

        if (!ctype_digit($versionId) || (int) $versionId < 1) {
            return FhirResponse::notFound(
                'The requested Encounter version was not found.'
            );
        }

        $history = FhirEncounterHistory::where(
            'encounter_id',
            $encounter->id
        )
            ->where('version_id', (int) $versionId)
            ->firstOrFail();

        // A deleted version cannot be returned as an ordinary resource.
        if ($history->action === 'delete') {
            return FhirResponse::operationOutcome(
                'error',
                'deleted',
                'This Encounter version represents a deleted resource.',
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
                    "/api/fhir/r4/encounter/{$history->fhir_id}/_history/{$history->version_id}"
                ),
            ]
        );
    }


    #[OA\Get(
        path: '/fhir/r4/encounter/_history',
        operationId: 'encounterSystemHistory',
        summary: 'Get Encounter type history',
        description: 'Returns history entries for Encounter resources accessible to the authenticated user.',
        tags: ['FHIR - Encounter'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                description: 'Maximum number of history entries to return (1-100)',
                schema: new OA\Schema(type: 'integer', default: 20, minimum: 1, maximum: 100)
            ),
            new OA\Parameter(
                name: '_since',
                in: 'query',
                required: false,
                description: 'Only return history entries recorded since this instant',
                schema: new OA\Schema(type: 'string', format: 'date-time')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'System history Bundle',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'Not authorized')
        ]
    )]
    /**
     * GET /Encounter/_history
     *
     * Returns Encounter history across the system,
     * restricted according to the authenticated user's permissions.
     */
    public function typeHistory(Request $request)
    {
        Gate::authorize('viewAny', FhirEncounter::class);

        if ($invalid = $this->validateHistoryParameters($request)) {
            return $invalid;
        }

        $user = $request->user();

        $query = FhirEncounterHistory::query();

        $isAdmin = $user->hasRole('admin')
            || $user->hasRole('super-admin');

        if (!$isAdmin) {
            $practitioner = $user->practitioner;

            if (!$practitioner) {
                return FhirResponse::forbidden();
            }

            $query->whereHas(
                'encounter.patient.activePractitioners',
                function ($q) use ($practitioner) {
                    $q->where(
                        'fhir_practitioners.id',
                        $practitioner->id
                    );
                }
            );
        }

        if ($since = $request->query('_since')) {
            $query->where('created_at', '>=', $since);
        }

        $count = (int) $request->query('_count', 20);

        $histories = $query
            ->orderByDesc('created_at')
            ->orderByDesc('version_id')
            ->paginate($count)
            ->withQueryString();

        return $this->historyBundle($histories, $request);
    }


    /**
     * Builds a FHIR history Bundle from paginated history records.
     */
    
    protected function historyBundle($histories, Request $request)
    {
        $entries = [];

        foreach ($histories as $history) {
            // The fullUrl identifies the resource, not a particular version.
            $resourceUrl = url(
                "/api/fhir/R4/Encounter/{$history->fhir_id}"
            );

            // This URL identifies the specific historical version.
            $versionUrl = $resourceUrl . '/_history/' . $history->version_id;

            $method = match ($history->action) {
                'create' => 'POST',
                'delete' => 'DELETE',
                default => 'PUT',
            };

            $status = match ($history->action) {
                'create' => '201 Created',
                'delete' => '204 No Content',
                default => '200 OK',
            };

            $response = [
                'status' => $status,
                'location' => $versionUrl,
                'etag' => 'W/"' . $history->version_id . '"',
                'lastModified' => $history->created_at->toIso8601String(),
            ];

            $entry = [
                'fullUrl' => $resourceUrl,

                'request' => [
                    'method' => $method,
                    'url' => "Encounter/{$history->fhir_id}",
                ],

                'response' => $response,
            ];

            // POST and PUT history entries contain the resource
            // as it existed after the interaction.
            // DELETE entries must not contain a resource.
            if ($history->action !== 'delete') {
                $resource = $history->resource;

                $resource['resourceType'] = 'Encounter';
                $resource['id'] = $history->fhir_id;

                $resource['meta'] = array_merge(
                    $resource['meta'] ?? [],
                    [
                        'versionId' => (string) $history->version_id,
                    ]
                );

                $resource['meta']['lastUpdated'] ??=
                    $history->created_at->toIso8601String();

                $entry['resource'] = $resource;
            }

            $entries[] = $entry;
        }

        $links = [
            [
                'relation' => 'self',
                'url' => $histories->url($histories->currentPage()),
            ],
            [
                'relation' => 'first',
                'url' => $histories->url(1),
            ],
            [
                'relation' => 'last',
                'url' => $histories->url($histories->lastPage()),
            ],
        ];
        
        if ($histories->currentPage() > 1) {
            $links[] = [
                'relation' => 'previous',
                'url' => $histories->previousPageUrl(),
            ];
        }
        
        if ($histories->hasMorePages()) {
            $links[] = [
                'relation' => 'next',
                'url' => $histories->nextPageUrl(),
            ];
        }

        $bundle = [
            'resourceType' => 'Bundle',
            'type' => 'history',
            'timestamp' => now()->toIso8601String(),
            'total' => $histories->total(),
            'link' => $links,
            'entry' => $entries,
        ];

        return FhirResponse::resource($bundle);
    }


    protected function validateHistoryParameters(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->query(),
            [
                '_count' => [
                    'sometimes',
                    'integer',
                    'min:1',
                    'max:100',
                ],

                '_since' => [
                    'sometimes',
                    'date',
                    'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/',
                ],
            ]
        );

        if ($validator->fails()) {
            return FhirResponse::validationErrors(
                $validator->errors()->toArray()
            );
        }

        return null;
    }


}
