<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirPractitioner;
use App\Services\Fhir\R4\PractitionerService;
use App\Support\Fhir\FhirResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class PractitionerController extends Controller
{
    public function __construct(
        protected PractitionerService $practitionerService
    ) {
    }

    /**
     * Search Practitioners.
     *
     * Supported parameters:
     * _id, active, gender, _count, _offset
     */
    #[OA\Get(
        path: '/fhir/r4/practitioner',
        operationId: 'searchPractitioners',
        tags: ['FHIR - Practitioner'],
        summary: 'Search Practitioners',
        description: 'Search Practitioner resources using supported search parameters.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: '_id',
                in: 'query',
                required: false,
                description: 'Search by FHIR logical ID.',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'active',
                in: 'query',
                required: false,
                description: 'Filter by active status.',
                schema: new OA\Schema(type: 'boolean')
            ),
            new OA\Parameter(
                name: 'gender',
                in: 'query',
                required: false,
                description: 'Filter by administrative gender.',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['male', 'female', 'other', 'unknown']
                )
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                required: false,
                description: 'Maximum number of results. Defaults to 20; maximum 100.',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 20
                )
            ),
            new OA\Parameter(
                name: '_offset',
                in: 'query',
                required: false,
                description: 'Custom zero-based pagination offset.',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 0,
                    default: 0
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Practitioner search results.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid search parameter.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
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
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function index(Request $request)
    {
        $query = FhirPractitioner::query();

        // Search by FHIR logical ID.
        if ($request->filled('_id')) {
            $query->where('fhir_id', $request->query('_id'));
        }

        // Search by active status.
        if ($request->has('active')) {
            $active = filter_var(
                $request->query('active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($active === null) {
                return FhirResponse::operationOutcome(
                    'error',
                    'invalid',
                    'The active parameter must be true or false.',
                    400,
                    'active'
                );
            }

            $query->where('resource->active', $active);
        }

        // Search by gender.
        if ($request->filled('gender')) {
            $query->where(
                'resource->gender',
                $request->query('gender')
            );
        }

        $total = (clone $query)->count();

        // Pagination.
        $count = max(
            1,
            min((int) $request->query('_count', 20), 100)
        );

        $offset = max(
            0,
            (int) $request->query('_offset', 0)
        );

        $practitioners = $query
            ->orderBy('id')
            ->offset($offset)
            ->limit($count)
            ->get();

        // Build Bundle entries.
        $entries = $practitioners->map(
            function ($practitioner) use ($request) {
                return [
                    'fullUrl' => $request->url() . '/' . $practitioner->fhir_id,
                    'resource' => $practitioner->resource,
                    'search' => [
                        'mode' => 'match',
                    ],
                ];
            }
        )->values()->all();

        // Build pagination links.
        $links = [
            [
                'relation' => 'self',
                'url' => $request->fullUrl(),
            ],
        ];

        if ($offset > 0) {
            $links[] = [
                'relation' => 'previous',
                'url' => $request->fullUrlWithQuery([
                    '_offset' => max(0, $offset - $count),
                    '_count' => $count,
                ]),
            ];
        }

        if (($offset + $count) < $total) {
            $links[] = [
                'relation' => 'next',
                'url' => $request->fullUrlWithQuery([
                    '_offset' => $offset + $count,
                    '_count' => $count,
                ]),
            ];
        }

        return FhirResponse::resource([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $total,
            'link' => $links,
            'entry' => $entries,
        ]);
    }

    /**
     * Create a Practitioner.
     */
    #[OA\Post(
        path: '/fhir/r4/practitioner',
        operationId: 'createPractitioner',
        tags: ['FHIR - Practitioner'],
        summary: 'Create Practitioner',
        description: 'Create a new FHIR Practitioner resource.',
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'Practitioner resource to create.',
            content: new OA\JsonContent(
                ref: '#/components/schemas/Practitioner'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Practitioner successfully created.',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'URL of the newly created Practitioner.',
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
                    ref: '#/components/schemas/Practitioner'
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
                description: 'Practitioner validation failed.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function store(Request $request)
    {
        try {
            $practitioner = $this->practitionerService->create(
                $request->all()
            );

            return FhirResponse::resource(
                $practitioner->resource,
                201,
                [
                    'Location' => $request->url() . '/' . $practitioner->fhir_id,
                    'ETag' => 'W/"' . $practitioner->version_id . '"',
                    'Last-Modified' => $practitioner->updated_at->toRfc7231String(),
                ]
            );

        } catch (ValidationException $exception) {
            return FhirResponse::validationErrors(
                $exception->errors()
            );

        } catch (ModelNotFoundException $exception) {
            return FhirResponse::notFound(
                'The requested Practitioner was not found.'
            );
        }
    }

    /**
     * Retrieve a Practitioner.
     */
    #[OA\Get(
        path: '/fhir/r4/practitioner/{id}',
        operationId: 'getPractitioner',
        tags: ['FHIR - Practitioner'],
        summary: 'Get Practitioner',
        description: 'Retrieve a Practitioner by its logical FHIR ID.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR Practitioner logical ID.',
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Practitioner resource.',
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
                    ref: '#/components/schemas/Practitioner'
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
                description: 'Practitioner not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function show(string $id)
    {
        try {
            $practitioner = $this->practitionerService->find($id);

            return FhirResponse::resource(
                $practitioner->resource,
                200,
                [
                    'ETag' => 'W/"' . $practitioner->version_id . '"',
                    'Last-Modified' => $practitioner->updated_at->toRfc7231String(),
                ]
            );

        } catch (ModelNotFoundException $exception) {
            return FhirResponse::notFound(
                'The requested Practitioner was not found.'
            );
        }
    }

    /**
     * Replace an existing Practitioner.
     */
    public function update(Request $request, string $id)
    {
        try {
            $practitioner = $this->practitionerService->update(
                $id,
                $request->all()
            );

            return FhirResponse::resource(
                $practitioner->resource,
                200,
                [
                    'ETag' => 'W/"' . $practitioner->version_id . '"',
                    'Last-Modified' => $practitioner->updated_at->toRfc7231String(),
                ]
            );

        } catch (ValidationException $exception) {
            return FhirResponse::validationErrors(
                $exception->errors()
            );

        } catch (ModelNotFoundException $exception) {
            return FhirResponse::notFound(
                'The requested Practitioner was not found.'
            );
        }
    }

    /**
     * Soft-delete a Practitioner.
     */
    #[OA\Put(
        path: '/fhir/r4/practitioner/{id}',
        operationId: 'updatePractitioner',
        tags: ['FHIR - Practitioner'],
        summary: 'Update Practitioner',
        description: 'Replace an existing Practitioner resource.',
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'FHIR Practitioner logical ID.',
                schema: new OA\Schema(type: 'string')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'Complete replacement Practitioner resource.',
            content: new OA\JsonContent(
                ref: '#/components/schemas/Practitioner'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Practitioner successfully updated.',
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
                    ref: '#/components/schemas/Practitioner'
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
                description: 'Practitioner not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Practitioner validation failed.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function destroy(string $id)
    {
        try {
            $this->practitionerService->delete($id);

            return response('', 204);

        } catch (ModelNotFoundException $exception) {
            return FhirResponse::notFound(
                'The requested Practitioner was not found.'
            );
        }
    }
}
