<?php

namespace App\Http\Controllers\Api\Fhir\R4;

use App\Exceptions\FhirVersionConflictException;
use App\Http\Controllers\Controller;
use App\Models\FhirAppointment;
use App\Models\FhirAppointmentHistory;
// use App\Models\FhirEncounter;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Services\Fhir\R4\AppointmentService;
use App\Services\Fhir\R4\FhirPractitionerPatientService;
use App\Support\Fhir\FhirResponse;
// use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use OpenApi\Attributes as OA;

class AppointmentController extends Controller
{
    public function __construct(
        private AppointmentService $service,
        private FhirPractitionerPatientService $assignments
    ) {
    }


    #[OA\Get(
        path: '/fhir/r4/appointment',
        operationId: 'searchAppointments',
        summary: 'Search Appointments',
        description: 'Searches Appointments using supported FHIR search parameters.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'patient',
                in: 'query',
                description: 'Patient reference',
                required: false,
                schema: new OA\Schema(type: 'string'),
                example: 'Patient/PATIENT-FHIR-ID'
            ),
            new OA\Parameter(
                name: 'practitioner',
                in: 'query',
                description: 'Practitioner reference',
                required: false,
                schema: new OA\Schema(type: 'string'),
                example: 'Practitioner/PRACTITIONER-FHIR-ID'
            ),
            new OA\Parameter(
                name: 'actor',
                in: 'query',
                description: 'Patient or Practitioner participant reference',
                required: false,
                schema: new OA\Schema(type: 'string'),
                example: 'Patient/PATIENT-FHIR-ID'
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Appointment status',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: [
                        'proposed',
                        'pending',
                        'booked',
                        'arrived',
                        'fulfilled',
                        'cancelled',
                        'noshow',
                        'entered-in-error',
                        'checked-in',
                        'waitlist',
                    ]
                )
            ),
            new OA\Parameter(
                name: 'date',
                in: 'query',
                description: 'Appointment start date (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date'
                )
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                description: 'Maximum number of results',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 20
                )
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                description: 'Page number',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    default: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Appointment search results',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Search Appointments.
     *
     * Supported parameters:
     * patient, practitioner, actor, status, date, _count, _page.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', FhirAppointment::class);

        try {
            $validated = $request->validate([
                'patient' => ['sometimes', 'string'],
                'practitioner' => ['sometimes', 'string'],
                'actor' => ['sometimes', 'string'],
                'status' => ['sometimes', 'string'],
                'date' => ['sometimes', 'string'],
                '_count' => ['sometimes', 'integer', 'min:1', 'max:100'],
                '_page' => ['sometimes', 'integer', 'min:1'],
            ]);
        } catch (ValidationException $e) {
            return FhirResponse::validationErrors($e->errors());
        }

        $user = $request->user();

        $query = FhirAppointment::query()
            ->with(['patient', 'practitioner']);

        // Practitioners can only see their own Appointments
        // involving Patients currently assigned to them.
        if (!$this->canManageAllAppointments($user)) {
            $practitioner = $user->practitioner;

            if (!$practitioner) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            $activePatientIds = $practitioner
                ->activePatients()
                ->pluck('fhir_patients.id');

            $query
                ->where('practitioner_id', $practitioner->id)
                ->whereIn('patient_id', $activePatientIds);
        }

        // Search by Patient.
        if (!empty($validated['patient'])) {
            $patientId = $this->extractReferenceId(
                $validated['patient'],
                'Patient'
            );

            if ($patientId === null) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            $patient = $this->assignments->findPatient($patientId);

            if (!$patient) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            $query->where('patient_id', $patient->id);
        }

        // Search by Practitioner.
        if (!empty($validated['practitioner'])) {
            $practitionerId = $this->extractReferenceId(
                $validated['practitioner'],
                'Practitioner'
            );

            if ($practitionerId === null) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            $practitioner = $this->assignments
                ->findPractitioner($practitionerId);

            if (!$practitioner) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            $query->where('practitioner_id', $practitioner->id);
        }

        // Search by either participant.
        if (!empty($validated['actor'])) {
            $actor = $this->parseActorReference($validated['actor']);

            if ($actor === null) {
                return FhirResponse::resource(
                    $this->emptySearchBundle()
                );
            }

            [$type, $fhirId] = $actor;

            if ($type === 'Patient') {
                $patient = $this->assignments->findPatient($fhirId);

                if (!$patient) {
                    return FhirResponse::resource(
                        $this->emptySearchBundle()
                    );
                }

                $query->where('patient_id', $patient->id);
            } else {
                $practitioner = $this->assignments
                    ->findPractitioner($fhirId);

                if (!$practitioner) {
                    return FhirResponse::resource(
                        $this->emptySearchBundle()
                    );
                }

                $query->where('practitioner_id', $practitioner->id);
            }
        }

        if (!empty($validated['status'])) {
            $query->where(
                'resource->status',
                $validated['status']
            );
        }

        // This implementation supports date matching by calendar date.
        if (!empty($validated['date'])) {
            $date = $validated['date'];

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return FhirResponse::validationErrors([
                    'date' => [
                        'The date parameter must use YYYY-MM-DD format.'
                    ],
                ]);
            }

            $query->whereDate('resource->start', $date);
        }

        $count = (int) ($validated['_count'] ?? 20);
        $page = (int) ($validated['_page'] ?? 1);

        $total = (clone $query)->count();

        $appointments = $query
            ->orderByDesc('created_at')
            ->offset(($page - 1) * $count)
            ->limit($count)
            ->get();

        $entries = $appointments->map(function ($appointment) {
            return [
                'fullUrl' => url(
                    "/api/fhir/R4/Appointment/{$appointment->fhir_id}"
                ),
                'resource' => $appointment->resource,
                'search' => [
                    'mode' => 'match',
                ],
            ];
        })->values()->all();

        $links = [
            [
                'relation' => 'self',
                'url' => $this->paginationUrl($request, $page),
            ],
        ];

        if ($page > 1) {
            $links[] = [
                'relation' => 'previous',
                'url' => $this->paginationUrl($request, $page - 1),
            ];
        }

        if (($page * $count) < $total) {
            $links[] = [
                'relation' => 'next',
                'url' => $this->paginationUrl($request, $page + 1),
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


    #[OA\Post(
        path: '/fhir/r4/appointment',
        operationId: 'createAppointment',
        summary: 'Create an Appointment',
        description: 'Creates a FHIR R4 Appointment involving one Patient and one Practitioner.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Appointment'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Appointment created successfully',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'Created Appointment version URL',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'ETag',
                        description: 'Appointment version identifier',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"1"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        description: 'Last modification timestamp',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Appointment'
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
                description: 'Not authorized to create this Appointment',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid Appointment resource or participant reference',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Create an Appointment.
     */
    public function store(Request $request)
    {
        try {
            $resource = $request->all();

            // $patientReference = $this->extractReferenceId(
            //     data_get($resource, 'participant.0.actor.reference')
            // );

            // Do not assume the Patient is always participant index zero.
            $patientReference = $this->findReferenceInParticipants(
                $resource,
                'Patient'
            );

            $practitionerReference = $this->findReferenceInParticipants(
                $resource,
                'Practitioner'
            );

            if (!$patientReference || !$practitionerReference) {
                return FhirResponse::validationErrors([
                    'participant' => [
                        'A valid Patient and Practitioner participant are required.'
                    ],
                ]);
            }

            $patient = $this->assignments->findPatient(
                $patientReference
            );

            if (!$patient) {
                return FhirResponse::validationErrors([
                    'participant' => [
                        'The referenced Patient does not exist.'
                    ],
                ]);
            }

            $practitioner = $this->assignments->findPractitioner(
                $practitionerReference
            );

            if (!$practitioner) {
                return FhirResponse::validationErrors([
                    'participant' => [
                        'The referenced Practitioner does not exist.'
                    ],
                ]);
            }

            $this->authorize('create', [
                FhirAppointment::class,
                $patient,
                $practitioner,
            ]);

            $appointment = $this->service->create(
                $resource,
                $patient,
                $practitioner,
                $request->user()
            );

            return FhirResponse::resource(
                $appointment->resource,
                201,
                [
                    'Location' => url(
                        "/api/fhir/R4/Appointment/{$appointment->fhir_id}/_history/1"
                    ),
                    'ETag' => 'W/"1"',
                    'Last-Modified' => $appointment->updated_at
                        ->toRfc7231String(),
                ]
            );
        } catch (ValidationException $e) {
            return FhirResponse::validationErrors(
                $e->errors()
            );
        } catch (InvalidArgumentException $e) {
            return FhirResponse::operationOutcome(
                'error',
                'invalid',
                $e->getMessage(),
                422
            );
        }
    }


    #[OA\Get(
        path: '/fhir/r4/appointment/{id}',
        operationId: 'showAppointment',
        summary: 'Retrieve an Appointment',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Appointment FHIR logical ID',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Appointment resource',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"1"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Appointment'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Appointment not found',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Retrieve an Appointment.
     */
    public function show(string $id)
    {
        $appointment = FhirAppointment::byFhirId($id)->first();

        if (!$appointment) {
            return FhirResponse::notFound(
                'The requested Appointment was not found.'
            );
        }

        $this->authorize('view', $appointment);

        return FhirResponse::resource(
            $appointment->resource,
            200,
            [
                'ETag' => 'W/"' . $appointment->version_id . '"',
                'Last-Modified' => $appointment->updated_at
                    ->toRfc7231String(),
            ]
        );
    }


    #[OA\Put(
        path: '/fhir/r4/appointment/{id}',
        operationId: 'updateAppointment',
        summary: 'Update an Appointment',
        description: 'Updates an Appointment using optimistic version control.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Appointment FHIR logical ID',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'If-Match',
                in: 'header',
                required: true,
                description: 'Current weak ETag of the Appointment',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'W/"1"'
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/Appointment'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Appointment updated successfully',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"2"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Appointment'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Missing or invalid If-Match header',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Appointment not found',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 412,
                description: 'Appointment version conflict',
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
     * Update an Appointment.
     */
    public function update(Request $request, string $id)
    {
        $appointment = FhirAppointment::byFhirId($id)->first();

        if (!$appointment) {
            return FhirResponse::notFound(
                'The requested Appointment was not found.'
            );
        }

        $this->authorize('update', $appointment);

        $ifMatch = $request->header('If-Match');

        if (!$ifMatch || !preg_match('/^W\/"(\d+)"$/', $ifMatch, $matches)) {
            return FhirResponse::operationOutcome(
                'error',
                'required',
                'A valid If-Match header containing the current weak ETag is required.',
                400
            );
        }

        $expectedVersion = (int) $matches[1];

        $resource = $request->all();

        if (
            isset($resource['id'])
            && $resource['id'] !== $appointment->fhir_id
        ) {
            return FhirResponse::validationErrors([
                'id' => [
                    'The resource ID cannot be changed during an update.'
                ],
            ]);
        }

        $patientReference = $this->findReferenceInParticipants(
            $resource,
            'Patient'
        );

        $practitionerReference = $this->findReferenceInParticipants(
            $resource,
            'Practitioner'
        );

        if (!$patientReference || !$practitionerReference) {
            return FhirResponse::validationErrors([
                'participant' => [
                    'A valid Patient and Practitioner participant are required.'
                ],
            ]);
        }

        $patient = $this->assignments->findPatient($patientReference);

        $practitioner = $this->assignments
            ->findPractitioner($practitionerReference);

        if (!$patient || !$practitioner) {
            return FhirResponse::validationErrors([
                'participant' => [
                    'The referenced Patient or Practitioner does not exist.'
                ],
            ]);
        }

        // Practitioners may update their own Appointment, but cannot
        // transfer it to another Patient or Practitioner.
        if (!$this->canManageAllAppointments($request->user())) {
            if (
                $patient->id !== $appointment->patient_id
                || $practitioner->id !== $appointment->practitioner_id
            ) {
                return FhirResponse::forbidden();
            }
        }

        try {
            $updated = $this->service->update(
                $appointment,
                $resource,
                $patient,
                $practitioner,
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
        } catch (FhirVersionConflictException $e) {
            return FhirResponse::operationOutcome(
                'error',
                'conflict',
                'The Appointment has been modified since the version supplied in If-Match.',
                412
            );
        } catch (ValidationException $e) {
            return FhirResponse::validationErrors(
                $e->errors()
            );
        } catch (InvalidArgumentException $e) {
            return FhirResponse::operationOutcome(
                'error',
                'invalid',
                $e->getMessage(),
                422
            );
        }
    }


    #[OA\Delete(
        path: '/fhir/r4/appointment/{id}',
        operationId: 'deleteAppointment',
        summary: 'Delete an Appointment',
        description: 'Soft-deletes an Appointment and records its deletion history.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Appointment FHIR logical ID',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'If-Match',
                in: 'header',
                required: true,
                description: 'Current weak ETag of the Appointment',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'W/"2"'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Appointment deleted successfully'
            ),
            new OA\Response(
                response: 400,
                description: 'Missing or invalid If-Match header',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Appointment not found',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 412,
                description: 'Appointment version conflict',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Delete an Appointment.
     */
    public function destroy(Request $request, string $id)
    {
        $appointment = FhirAppointment::byFhirId($id)->first();

        if (!$appointment) {
            return FhirResponse::notFound(
                'The requested Appointment was not found.'
            );
        }

        $this->authorize('delete', $appointment);

        $ifMatch = $request->header('If-Match');

        if (!$ifMatch || !preg_match('/^W\/"(\d+)"$/', $ifMatch, $matches)) {
            return FhirResponse::operationOutcome(
                'error',
                'required',
                'A valid If-Match header containing the current weak ETag is required.',
                400
            );
        }

        try {
            $this->service->delete(
                $appointment,
                (int) $matches[1],
                $request->user()
            );

            return response()->noContent();
        } catch (FhirVersionConflictException $e) {
            return FhirResponse::operationOutcome(
                'error',
                'conflict',
                'The Appointment has been modified since the version supplied in If-Match.',
                412
            );
        }
    }


    #[OA\Get(
        path: '/fhir/r4/appointment/{id}/_history',
        operationId: 'appointmentHistory',
        summary: 'Retrieve Appointment history',
        description: 'Returns all recorded versions of a specific Appointment.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Appointment FHIR logical ID',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: '_since',
                in: 'query',
                description: 'Return history entries recorded on or after this date-time',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date-time'
                )
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                description: 'Maximum number of history entries',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 20
                )
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                description: 'Page number',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    default: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Appointment history Bundle',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Appointment not found',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Retrieve all versions of one Appointment.
     */
    public function history(Request $request, string $id)
    {
        $appointment = FhirAppointment::withTrashed()
            ->byFhirId($id)
            ->first();

        if (!$appointment) {
            return FhirResponse::notFound(
                'The requested Appointment was not found.'
            );
        }

        $this->authorize('view', $appointment);

        return $this->buildHistoryBundle(
            $request,
            $appointment->history()
        );
    }


    #[OA\Get(
        path: '/fhir/a4/Appointment/{id}/_history/{versionId}',
        operationId: 'appointmentVersionHistory',
        summary: 'Retrieve a specific Appointment version',
        description: 'Returns a particular historical version of an Appointment.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Appointment FHIR logical ID',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'versionId',
                in: 'path',
                required: true,
                description: 'Appointment version number',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historical Appointment resource',
                headers: [
                    new OA\Header(
                        header: 'ETag',
                        schema: new OA\Schema(
                            type: 'string',
                            example: 'W/"1"'
                        )
                    ),
                    new OA\Header(
                        header: 'Last-Modified',
                        schema: new OA\Schema(type: 'string')
                    ),
                    new OA\Header(
                        header: 'Content-Location',
                        schema: new OA\Schema(type: 'string')
                    ),
                ],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Appointment'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Appointment or version not found',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
            new OA\Response(
                response: 410,
                description: 'The requested version represents a deleted resource',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Retrieve one specific version of an Appointment.
     */
    public function versionHistory(string $id, int $versionId)
    {
        $appointment = FhirAppointment::withTrashed()
            ->byFhirId($id)
            ->first();

        if (!$appointment) {
            return FhirResponse::notFound(
                'The requested Appointment was not found.'
            );
        }

        $this->authorize('view', $appointment);

        $history = $appointment->history()
            ->where('version_id', $versionId)
            ->first();

        if (!$history) {
            return FhirResponse::notFound(
                'The requested Appointment version was not found.'
            );
        }

        if ($history->action === 'delete') {
            return FhirResponse::operationOutcome(
                'error',
                'deleted',
                'This Appointment version represents a deleted resource.',
                410
            );
        }

        return FhirResponse::resource(
            $history->resource,
            200,
            [
                'ETag' => 'W/"' . $history->version_id . '"',
                'Last-Modified' => $history->created_at
                    ->toRfc7231String(),
                'Content-Location' => url(
                    "/api/fhir/R4/Appointment/{$id}/_history/{$versionId}"
                ),
            ]
        );
    }


    #[OA\Get(
        path: '/fhir/r4/appointment/_history',
        operationId: 'appointmentTypeHistory',
        summary: 'Retrieve Appointment type history',
        description: 'Returns version history across all accessible Appointment resources.',
        tags: ['FHIR - Appointment'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: '_since',
                in: 'query',
                description: 'Return history entries recorded on or after this date-time',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date-time'
                )
            ),
            new OA\Parameter(
                name: '_count',
                in: 'query',
                description: 'Maximum number of history entries',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 20
                )
            ),
            new OA\Parameter(
                name: '_page',
                in: 'query',
                description: 'Page number',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    default: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Appointment history Bundle',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Bundle'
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
                description: 'Access denied',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OperationOutcome'
                )
            ),
        ]
    )]
    /**
     * Retrieve history across the Appointment resource type.
     */
    public function typeHistory(Request $request)
    {
        Gate::authorize('viewAny', FhirAppointment::class);

        $parameters = $this->historyParameters($request);

        if ($parameters instanceof \Illuminate\Http\JsonResponse) {
            return $parameters;
        }

        $query = FhirAppointmentHistory::query()
            ->with('appointment');

        if (!$this->canManageAllAppointments($request->user())) {
            $practitioner = $request->user()->practitioner;

            if (!$practitioner) {
                return FhirResponse::resource([
                    'resourceType' => 'Bundle',
                    'type' => 'history',
                    'total' => 0,
                    'entry' => [],
                ]);
            }

            $activePatientIds = $practitioner
                ->activePatients()
                ->pluck('fhir_patients.id');

            $query->whereHas('appointment', function ($q) use (
                $practitioner,
                $activePatientIds
            ) {
                $q->where('practitioner_id', $practitioner->id)
                    ->whereIn('patient_id', $activePatientIds);
            });
        }

        if ($parameters['since']) {
            $query->where('created_at', '>=', $parameters['since']);
        }

        return $this->buildHistoryBundle(
            $request,
            $query,
            $parameters['count'],
            $parameters['page']
        );
    }

    /**
     * Build a FHIR history Bundle.
     */
    private function buildHistoryBundle(
        Request $request,
        $query,
        ?int $count = null,
        ?int $page = null
    ) {
        if ($count === null || $page === null) {
            $parameters = $this->historyParameters($request);

            if ($parameters instanceof \Illuminate\Http\JsonResponse) {
                return $parameters;
            }

            $count = $parameters['count'];
            $page = $parameters['page'];

            if ($parameters['since']) {
                $query->where(
                    'created_at',
                    '>=',
                    $parameters['since']
                );
            }
        }

        $total = (clone $query)->count();

        $records = $query
            ->orderByDesc('version_id')
            ->offset(($page - 1) * $count)
            ->limit($count)
            ->get();

        $entries = $records->map(function ($history) {
            $appointmentId = $history->fhir_id;
            $version = $history->version_id;

            $method = match ($history->action) {
                'create' => 'POST',
                'update' => 'PUT',
                'delete' => 'DELETE',
                default => 'GET',
            };

            $status = match ($history->action) {
                'create' => '201 Created',
                'update' => '200 OK',
                'delete' => '204 No Content',
                default => '200 OK',
            };

            $entry = [
                'request' => [
                    'method' => $method,
                    'url' => 'Appointment/' . $appointmentId,
                ],
                'response' => [
                    'status' => $status,
                    'etag' => 'W/"' . $version . '"',
                    'lastModified' => $history->created_at
                        ->toIso8601String(),
                    'location' => url(
                        "/api/fhir/R4/Appointment/{$appointmentId}/_history/{$version}"
                    ),
                ],
            ];

            if ($history->action !== 'delete') {
                $entry['fullUrl'] = url(
                    "/api/fhir/R4/Appointment/{$appointmentId}"
                );

                $entry['resource'] = $history->resource;
            }

            return $entry;
        })->values()->all();

        $links = [
            [
                'relation' => 'self',
                'url' => $this->paginationUrl($request, $page),
            ],
        ];

        if ($page > 1) {
            $links[] = [
                'relation' => 'previous',
                'url' => $this->paginationUrl($request, $page - 1),
            ];
        }

        if (($page * $count) < $total) {
            $links[] = [
                'relation' => 'next',
                'url' => $this->paginationUrl($request, $page + 1),
            ];
        }

        return FhirResponse::resource([
            'resourceType' => 'Bundle',
            'type' => 'history',
            'total' => $total,
            'link' => $links,
            'entry' => $entries,
        ]);
    }

    /**
     * Validate history query parameters.
     */
    private function historyParameters(Request $request): array|\Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                '_since' => ['sometimes', 'date'],
                '_count' => ['sometimes', 'integer', 'min:1', 'max:100'],
                '_page' => ['sometimes', 'integer', 'min:1'],
            ]);
        } catch (ValidationException $e) {
            return FhirResponse::validationErrors($e->errors());
        }

        return [
            'since' => $validated['_since'] ?? null,
            'count' => (int) ($validated['_count'] ?? 20),
            'page' => (int) ($validated['_page'] ?? 1),
        ];
    }

    /**
     * Find a Patient or Practitioner reference in participant.
     */
    private function findReferenceInParticipants(
        array $resource,
        string $resourceType
    ): ?string {
        foreach ($resource['participant'] ?? [] as $participant) {
            $reference = data_get($participant, 'actor.reference');

            $id = $this->extractReferenceId(
                $reference,
                $resourceType
            );

            if ($id !== null) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Extract a logical ID from a relative or absolute FHIR reference.
     */
    private function extractReferenceId(
        ?string $reference,
        ?string $expectedType = null
    ): ?string {
        if (!$reference) {
            return null;
        }

        $pattern = $expectedType
            ? '~(?:^|/)' . preg_quote($expectedType, '~') . '/([^/]+)$~'
            : '~(?:^|/)(Patient|Practitioner)/([^/]+)$~';

        if (!preg_match($pattern, $reference, $matches)) {
            return null;
        }

        return $expectedType
            ? $matches[1]
            : $matches[2];
    }

    /**
     * Parse an actor reference into resource type and logical ID.
     */
    private function parseActorReference(string $reference): ?array
    {
        if (!preg_match(
            '~(?:^|/)(Patient|Practitioner)/([^/]+)$~',
            $reference,
            $matches
        )) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    /**
     * Determine whether the user can manage all Appointments.
     */
    private function canManageAllAppointments($user): bool
    {
        return $user->hasRole('admin')
            || $user->hasRole('super-admin');
    }

    /**
     * Generate a pagination URL while preserving query parameters.
     */
    private function paginationUrl(
        Request $request,
        int $page
    ): string {
        return $request->fullUrlWithQuery([
            '_page' => $page,
        ]);
    }

    /**
     * Return an empty FHIR searchset Bundle.
     */
    private function emptySearchBundle(): array
    {
        return [
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => 0,
            'entry' => [],
        ];
    }
}
