<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Http\Controllers\Controller;
use App\Models\FhirPatient;
use App\Services\Fhir\R4\FhirResponse;
use App\Services\Fhir\R4\PatientValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;
use App\Services\Fhir\R4\FhirPractitionerPatientService;

class PatientController extends Controller
{
    public function __construct(
        protected PatientValidator $validator,
        protected FhirPractitionerPatientService $assignments
    ) {}

    /*
    |--------------------------------------------------------------------------
    | CREATE PATIENT
    |--------------------------------------------------------------------------
    | POST /api/fhir/R4/Patient
    */

    #[OA\Post(
        path: '/fhir/r4/patient',
        summary: 'Create a Patient',
        tags: ['FHIR - Patient'],
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Patient'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Patient created successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Patient'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function store(Request $request)
    {
        $data = $this->validator->validate($request->all());
    
        $user = $request->user();
    
        $id = (string) Str::uuid();
        $now = now()->toIso8601String();
    
        unset($data['id']);
    
        $data['id'] = $id;
    
        $data['meta'] = array_merge(
            $data['meta'] ?? [],
            [
                'versionId' => '1',
                'lastUpdated' => $now,
            ]
        );
    
        $patient = DB::transaction(function () use (
            $data,
            $id,
            $user
        ) {
            // Create the Patient.
            $patient = FhirPatient::create([
                'fhir_id' => $id,
                'resource' => $data,
                'version_id' => 1,
                'created_by' => $user->id,
            ]);
    
            // Automatically assign the Patient to the enrolling Practitioner.
            $practitioner = $user->practitioner;
    
            if ($practitioner) {
                $this->assignments->assign(
                    $practitioner,
                    $patient,
                    $user
                );
            }
    
            return $patient;
        });
    
        return FhirResponse::resource(
            $patient->resource,
            201,
            [
                'Location' => url(
                    "/api/fhir/R4/Patient/{$id}/_history/1"
                ),
                'ETag' => 'W/"1"',
                'Last-Modified' => now()->toRfc7231String(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | READ PATIENT
    |--------------------------------------------------------------------------
    | GET /api/fhir/R4/Patient/{id}
    */
    #[OA\Get(
        path: '/fhir/r4/patient/{id}',
        operationId: 'getPatient',
        summary: 'Get a Patient',
        description: 'Returns a FHIR R4 Patient resource identified by its logical ID.',
        tags: ['FHIR - Patient'],
        security: [
            ['BearerAuth' => []]
        ],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Logical ID of the Patient resource.',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    example: '550e8400-e29b-41d4-a716-446655440000'
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Patient resource retrieved successfully.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        description: 'Resource version identifier.',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"1"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification date of the resource.',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'Fri, 04 Dec 2026 10:30:00 GMT'
                        )
                    )
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Patient'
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
                description: 'Authenticated user is not authorized to access this Patient.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 404,
                description: 'Patient resource not found.',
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
        $patient = FhirPatient::where('fhir_id', $id)->first();

        if (!$patient) {
            return FhirResponse::notFound();
        }

        return FhirResponse::resource(
            $patient->resource,
            200,
            [
                'ETag' => 'W/"' . $patient->version_id . '"',
                'Last-Modified' => $patient->updated_at->toRfc7231String(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PATIENT
    |--------------------------------------------------------------------------
    | PUT /api/fhir/R4/Patient/{id}
    */
    #[OA\Put(
        path: '/fhir/r4/patient/{id}',
        operationId: 'updatePatient',
        summary: 'Update a Patient',
        description: 'Replaces an existing FHIR R4 Patient resource. The Patient logical ID in the URL identifies the resource being updated.',
        tags: ['FHIR - Patient'],
        security: [
            ['BearerAuth' => []]
        ],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Logical ID of the Patient resource to update.',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    example: '550e8400-e29b-41d4-a716-446655440000'
                )
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'Complete FHIR R4 Patient resource. The resourceType must be Patient.',
            content: new OA\JsonContent(
                ref: '#/components/schemas/Patient'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Patient resource updated successfully.',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        description: 'Version identifier of the updated resource.',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"2"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Date and time the resource was last updated.',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'Fri, 04 Dec 2026 11:30:00 GMT'
                        )
                    )
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Patient'
                )
            ),

            new OA\Response(
                response: 400,
                description: 'Malformed request or invalid resource structure.',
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
                description: 'Authenticated user is not authorized to update this Patient.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 404,
                description: 'Patient resource not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 409,
                description: 'Version conflict while updating the Patient resource.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 422,
                description: 'FHIR validation failed.',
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
    public function update(Request $request, string $id)
    {
        $patient = FhirPatient::where('fhir_id', $id)->first();

        if (!$patient) {
            return FhirResponse::notFound();
        }

        $data = $this->validator->validate($request->all());

        if (isset($data['id']) && $data['id'] !== $id) {
            return FhirResponse::outcome(
                'error',
                'invalid',
                'The Patient resource ID must match the request URL.',
                400
            );
        }

        $version = $patient->version_id + 1;

        $data['id'] = $id;

        $data['meta'] = array_merge(
            $data['meta'] ?? [],
            [
                'versionId' => (string) $version,
                'lastUpdated' => now()->toIso8601String(),
            ]
        );

        $patient->update([
            'resource' => $data,
            'version_id' => $version,
        ]);

        return FhirResponse::resource(
            $patient->fresh()->resource,
            200,
            [
                'ETag' => 'W/"' . $version . '"',
                'Last-Modified' => now()->toRfc7231String(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE PATIENT
    |--------------------------------------------------------------------------
    | DELETE /api/fhir/R4/Patient/{id}
    */
    #[OA\Delete(
        path: '/fhir/r4/patient/{id}',
        operationId: 'deletePatient',
        summary: 'Delete a Patient',
        description: 'Deletes an existing FHIR R4 Patient resource identified by its logical ID.',
        tags: ['FHIR - Patient'],
        security: [
            ['BearerAuth' => []]
        ],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Logical ID of the Patient resource to delete.',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    example: '550e8400-e29b-41d4-a716-446655440000'
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Patient resource deleted successfully. No response body is returned.'
            ),

            new OA\Response(
                response: 200,
                description: 'Patient deletion processed with an OperationOutcome.',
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
                description: 'Authenticated user is not authorized to delete this Patient.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 404,
                description: 'Patient resource not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),

            new OA\Response(
                response: 409,
                description: 'Patient cannot be deleted because of a resource conflict.',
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
        $patient = FhirPatient::where('fhir_id', $id)->first();

        if (!$patient) {
            return FhirResponse::notFound();
        }

        // Soft delete preserves the database record.
        $patient->delete();

        return response()->noContent();
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH PATIENTS
    |--------------------------------------------------------------------------
    | GET /api/fhir/R4/Patient?name=John
    */
    #[OA\Get(
        path: '/fhir/r4/patient',
        operationId: 'searchPatients',
        summary: 'Search Patients',
        description: 'Searches for FHIR R4 Patient resources using supported search parameters. Results are returned in a FHIR Bundle.',
        tags: ['FHIR - Patient'],
        security: [
            ['BearerAuth' => []]
        ],
        parameters: [
            new OA\Parameter(
                name: '_id',
                description: 'Search by Patient logical ID.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'patient-123')
            ),
            new OA\Parameter(
                name: 'identifier',
                description: 'Search by Patient identifier value.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'PAT-000123')
            ),
            new OA\Parameter(
                name: 'name',
                description: 'Search by any part of the Patient name.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'John')
            ),
            new OA\Parameter(
                name: 'family',
                description: 'Search by family name.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'Doe')
            ),
            new OA\Parameter(
                name: 'given',
                description: 'Search by given name.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'John')
            ),
            new OA\Parameter(
                name: 'gender',
                description: 'Search by administrative gender.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['male', 'female', 'other', 'unknown']
                )
            ),
            new OA\Parameter(
                name: 'birthdate',
                description: 'Search by date of birth.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date',
                    example: '1990-05-15'
                )
            ),
            new OA\Parameter(
                name: 'active',
                description: 'Search by whether the Patient record is active.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'boolean',
                    example: true
                )
            ),
            new OA\Parameter(
                name: 'email',
                description: 'Search by email address.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'email',
                    example: 'john@example.com'
                )
            ),
            new OA\Parameter(
                name: 'phone',
                description: 'Search by telephone number.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    example: '+2348012345678'
                )
            ),
            new OA\Parameter(
                name: '_count',
                description: 'Maximum number of results to return.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 20,
                    example: 20
                )
            ),
            new OA\Parameter(
                name: '_offset',
                description: 'Number of records to skip for pagination. This is a custom parameter, not a standard FHIR search parameter.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 0,
                    default: 0,
                    example: 0
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Patient search completed successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid search parameter or malformed request.',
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
                description: 'User is not authorized to search Patient resources.',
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
        $query = FhirPatient::query();

        /*
         * Logical ID
         */
        if ($request->filled('_id')) {
            $query->where('fhir_id', $request->input('_id'));
        }

        /*
         * Active
         */
        if ($request->has('active')) {
            $active = filter_var(
                $request->input('active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($active === null) {
                return FhirResponse::outcome(
                    'error',
                    'invalid',
                    'Invalid active search parameter.'
                );
            }

            $query->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(resource, '$.active')) = ?",
                [$active ? 'true' : 'false']
            );
        }

        /*
         * Gender
         */
        if ($request->filled('gender')) {
            $query->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(resource, '$.gender')) = ?",
                [$request->input('gender')]
            );
        }

        /*
         * Birth date (exact date)
         */
        if ($request->filled('birthdate')) {
            $birthdate = $request->input('birthdate');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
                return FhirResponse::outcome(
                    'error',
                    'invalid',
                    'Birthdate must use YYYY-MM-DD format.'
                );
            }

            $query->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(resource, '$.birthDate')) = ?",
                [$birthdate]
            );
        }

        /*
         * Patient name
         */
        if ($request->filled('name')) {
            $name = $request->input('name');

            $query->whereRaw(
                "JSON_SEARCH(resource, 'one', ?, NULL, '$.name[*].family', '$.name[*].given[*]', '$.name[*].text') IS NOT NULL",
                ['%' . addcslashes($name, '%_') . '%']
            );
        }

        /*
         * Family name
         */
        if ($request->filled('family')) {
            $family = $request->input('family');

            $query->whereRaw(
                "JSON_SEARCH(resource, 'one', ?, NULL, '$.name[*].family') IS NOT NULL",
                ['%' . addcslashes($family, '%_') . '%']
            );
        }

        /*
         * Given name
         */
        if ($request->filled('given')) {
            $given = $request->input('given');

            $query->whereRaw(
                "JSON_SEARCH(resource, 'one', ?, NULL, '$.name[*].given[*]') IS NOT NULL",
                ['%' . addcslashes($given, '%_') . '%']
            );
        }

        /*
         * Email
         */
        if ($request->filled('email')) {
            $email = $request->input('email');

            $query->whereRaw(
                "JSON_SEARCH(resource, 'one', ?, NULL, '$.telecom[*].value') IS NOT NULL",
                [$email]
            );
        }

        /*
         * Phone
         */
        if ($request->filled('phone')) {
            $phone = $request->input('phone');

            $query->whereRaw(
                "JSON_SEARCH(resource, 'one', ?, NULL, '$.telecom[*].value') IS NOT NULL",
                [$phone]
            );
        }

        /*
         * Identifier
         * Supports identifier=value and identifier=system|value.
         */
        if ($request->filled('identifier')) {
            $identifier = $request->input('identifier');

            if (str_contains($identifier, '|')) {
                [$system, $value] = explode('|', $identifier, 2);

                $query->whereRaw(
                    "JSON_SEARCH(resource, 'one', ?, NULL, '$.identifier[*].system') IS NOT NULL",
                    [$system]
                );

                $query->whereRaw(
                    "JSON_SEARCH(resource, 'one', ?, NULL, '$.identifier[*].value') IS NOT NULL",
                    [$value]
                );
            } else {
                $query->whereRaw(
                    "JSON_SEARCH(resource, 'one', ?, NULL, '$.identifier[*].value') IS NOT NULL",
                    [$identifier]
                );
            }
        }

        /*
         * Pagination
         */
        $count = (int) $request->input('_count', 20);
        $count = max(1, min($count, 100));

        $total = (clone $query)->count();

        $patients = $query
            ->orderBy('created_at', 'desc')
            ->offset(max(0, (int) $request->input('_offset', 0)))
            ->limit($count)
            ->get();

        $entries = $patients->map(function ($patient) {
            return [
                'fullUrl' => url(
                    "/api/fhir/R4/Patient/{$patient->fhir_id}"
                ),
                'resource' => $patient->resource,
                'search' => [
                    'mode' => 'match',
                ],
            ];
        })->values()->all();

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

        return FhirResponse::resource($bundle);
    }


    #[OA\Get(
        path: '/fhir/r4/metadata',
        operationId: 'getCapabilityStatement',
        summary: 'Get FHIR Server Capability Statement',
        description: 'Returns the FHIR R4 CapabilityStatement describing the capabilities and supported interactions of this FHIR server.',
        tags: ['FHIR - Server'],
        security: [
            ['BearerAuth' => []]
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'CapabilityStatement returned successfully.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/CapabilityStatement'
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
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            )
        ]
    )]
    public function metadata()
    {
        return FhirResponse::resource([
            'resourceType' => 'CapabilityStatement',
            'status' => 'active',
            'date' => now()->toIso8601String(),
            'kind' => 'instance',
            'fhirVersion' => '4.0.1',
            'format' => [
                'application/fhir+json',
                'application/json',
            ],
            'rest' => [
                [
                    'mode' => 'server',
                    'resource' => [
                        [
                            'type' => 'Patient',
                            'interaction' => [
                                ['code' => 'read'],
                                ['code' => 'create'],
                                ['code' => 'update'],
                                ['code' => 'delete'],
                                ['code' => 'search-type'],
                            ],
                            'searchParam' => [
                                [
                                    'name' => '_id',
                                    'type' => 'token',
                                ],
                                [
                                    'name' => 'identifier',
                                    'type' => 'token',
                                ],
                                [
                                    'name' => 'name',
                                    'type' => 'string',
                                ],
                                [
                                    'name' => 'family',
                                    'type' => 'string',
                                ],
                                [
                                    'name' => 'given',
                                    'type' => 'string',
                                ],
                                [
                                    'name' => 'gender',
                                    'type' => 'token',
                                ],
                                [
                                    'name' => 'birthdate',
                                    'type' => 'date',
                                ],
                                [
                                    'name' => 'active',
                                    'type' => 'token',
                                ],
                                [
                                    'name' => 'email',
                                    'type' => 'token',
                                ],
                                [
                                    'name' => 'phone',
                                    'type' => 'token',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

}
