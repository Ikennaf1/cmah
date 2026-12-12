<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Appointment',
    type: 'object',
    required: [
        'resourceType',
        'status',
        'participant',
    ],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            example: 'Appointment'
        ),
        new OA\Property(
            property: 'id',
            type: 'string',
            format: 'uuid',
            example: '550e8400-e29b-41d4-a716-446655440000'
        ),
        new OA\Property(
            property: 'meta',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'versionId',
                    type: 'string',
                    example: '1'
                ),
                new OA\Property(
                    property: 'lastUpdated',
                    type: 'string',
                    format: 'date-time',
                    example: '2026-12-10T10:00:00+01:00'
                ),
            ]
        ),
        new OA\Property(
            property: 'identifier',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'system',
                        type: 'string',
                        example: 'https://example.com/appointments'
                    ),
                    new OA\Property(
                        property: 'value',
                        type: 'string',
                        example: 'APT-001'
                    ),
                ]
            )
        ),
        new OA\Property(
            property: 'status',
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
            ],
            example: 'booked'
        ),
        new OA\Property(
            property: 'cancelationReason',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'coding',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'system', type: 'string'),
                            new OA\Property(property: 'code', type: 'string'),
                            new OA\Property(property: 'display', type: 'string'),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'text',
                    type: 'string',
                    example: 'Patient requested cancellation'
                ),
            ]
        ),
        new OA\Property(
            property: 'serviceCategory',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/CodeableConcept'
            )
        ),
        new OA\Property(
            property: 'serviceType',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/CodeableConcept'
            )
        ),
        new OA\Property(
            property: 'specialty',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/CodeableConcept'
            )
        ),
        new OA\Property(
            property: 'appointmentType',
            ref: '#/components/schemas/CodeableConcept'
        ),
        new OA\Property(
            property: 'reasonCode',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/CodeableConcept'
            )
        ),
        new OA\Property(
            property: 'reasonReference',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Reference'
            )
        ),
        new OA\Property(
            property: 'priority',
            type: 'integer',
            example: 5
        ),
        new OA\Property(
            property: 'description',
            type: 'string',
            example: 'General medical consultation'
        ),
        new OA\Property(
            property: 'supportingInformation',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Reference'
            )
        ),
        new OA\Property(
            property: 'start',
            type: 'string',
            format: 'date-time',
            example: '2026-12-15T10:00:00+01:00'
        ),
        new OA\Property(
            property: 'end',
            type: 'string',
            format: 'date-time',
            example: '2026-12-15T10:30:00+01:00'
        ),
        new OA\Property(
            property: 'minutesDuration',
            type: 'integer',
            example: 30
        ),
        new OA\Property(
            property: 'created',
            type: 'string',
            format: 'date-time',
            example: '2026-12-10T09:00:00+01:00'
        ),
        new OA\Property(
            property: 'comment',
            type: 'string',
            example: 'Please arrive 10 minutes early.'
        ),
        new OA\Property(
            property: 'patientInstruction',
            type: 'string',
            example: 'Bring previous medical records.'
        ),
        new OA\Property(
            property: 'participant',
            type: 'array',
            minItems: 2,
            maxItems: 2,
            items: new OA\Items(
                type: 'object',
                required: [
                    'actor',
                    'status',
                ],
                properties: [
                    new OA\Property(
                        property: 'type',
                        type: 'array',
                        items: new OA\Items(
                            ref: '#/components/schemas/CodeableConcept'
                        )
                    ),
                    new OA\Property(
                        property: 'actor',
                        type: 'object',
                        required: ['reference'],
                        properties: [
                            new OA\Property(
                                property: 'reference',
                                type: 'string',
                                example: 'Patient/550e8400-e29b-41d4-a716-446655440001'
                            ),
                            new OA\Property(
                                property: 'display',
                                type: 'string',
                                example: 'John Doe'
                            ),
                        ]
                    ),
                    new OA\Property(
                        property: 'required',
                        type: 'string',
                        enum: [
                            'required',
                            'optional',
                            'information-only',
                        ],
                        example: 'required'
                    ),
                    new OA\Property(
                        property: 'status',
                        type: 'string',
                        enum: [
                            'accepted',
                            'declined',
                            'tentative',
                            'needs-action',
                        ],
                        example: 'accepted'
                    ),
                    new OA\Property(
                        property: 'period',
                        ref: '#/components/schemas/Period'
                    ),
                ]
            )
        ),
        new OA\Property(
            property: 'requestedPeriod',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Period'
            )
        ),
    ],
    example: [
        'resourceType' => 'Appointment',
        'status' => 'booked',
        'start' => '2026-12-15T10:00:00+01:00',
        'end' => '2026-12-15T10:30:00+01:00',
        'minutesDuration' => 30,
        'description' => 'General medical consultation',
        'participant' => [
            [
                'actor' => [
                    'reference' => 'Patient/YOUR-PATIENT-FHIR-ID',
                ],
                'required' => 'required',
                'status' => 'accepted',
            ],
            [
                'actor' => [
                    'reference' => 'Practitioner/YOUR-PRACTITIONER-FHIR-ID',
                ],
                'required' => 'required',
                'status' => 'accepted',
            ],
        ],
    ]
)]
class Appointment
{
}
