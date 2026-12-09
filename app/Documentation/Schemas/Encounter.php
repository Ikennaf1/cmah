<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Encounter',
    type: 'object',
    description: 'FHIR R4 Encounter resource',
    required: ['resourceType', 'status', 'class', 'subject'],
    example: [
        'resourceType' => 'Encounter',
        'status' => 'in-progress',
        'class' => [
            'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
            'code' => 'AMB',
            'display' => 'ambulatory',
        ],
        'subject' => [
            'reference' => 'Patient/123456',
        ],
        'period' => [
            'start' => '2026-12-08T09:00:00Z',
        ],
        'reasonCode' => [
            [
                'text' => 'General medical consultation',
            ],
        ],
    ]
)]
class Encounter
{
    #[OA\Property(
        property: 'resourceType',
        type: 'string',
        example: 'Encounter'
    )]
    public string $resourceType;

    #[OA\Property(
        property: 'id',
        type: 'string',
        example: '12345678-1234-1234-1234-123456789012'
    )]
    public ?string $id = null;

    #[OA\Property(
        property: 'status',
        type: 'string',
        enum: [
            'planned',
            'arrived',
            'triaged',
            'in-progress',
            'onleave',
            'finished',
            'cancelled',
            'entered-in-error',
            'unknown',
        ],
        example: 'in-progress'
    )]
    public string $status;

    #[OA\Property(
        property: 'class',
        type: 'object',
        required: ['code'],
        properties: [
            new OA\Property(property: 'system', type: 'string'),
            new OA\Property(property: 'version', type: 'string'),
            new OA\Property(property: 'code', type: 'string', example: 'AMB'),
            new OA\Property(property: 'display', type: 'string', example: 'ambulatory'),
        ]
    )]
    public object $class;

    #[OA\Property(
        property: 'subject',
        type: 'object',
        required: ['reference'],
        properties: [
            new OA\Property(
                property: 'reference',
                type: 'string',
                example: 'Patient/123456'
            ),
            new OA\Property(
                property: 'display',
                type: 'string',
                example: 'John Doe'
            ),
        ]
    )]
    public object $subject;

    #[OA\Property(
        property: 'period',
        type: 'object',
        properties: [
            new OA\Property(
                property: 'start',
                type: 'string',
                format: 'date-time'
            ),
            new OA\Property(
                property: 'end',
                type: 'string',
                format: 'date-time'
            ),
        ]
    )]
    public ?object $period = null;

    #[OA\Property(
        property: 'reasonCode',
        type: 'array',
        items: new OA\Items(
            type: 'object',
            properties: [
                new OA\Property(property: 'text', type: 'string'),
            ]
        )
    )]
    public ?array $reasonCode = null;

    #[OA\Property(
        property: 'participant',
        type: 'array',
        items: new OA\Items(
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'individual',
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'reference',
                            type: 'string',
                            example: 'Practitioner/123456'
                        ),
                    ]
                ),
            ]
        )
    )]
    public ?array $participant = null;

    #[OA\Property(
        property: 'serviceProvider',
        type: 'object',
        properties: [
            new OA\Property(
                property: 'reference',
                type: 'string',
                example: 'Organization/123456'
            ),
        ]
    )]
    public ?object $serviceProvider = null;

    #[OA\Property(
        property: 'meta',
        type: 'object',
        properties: [
            new OA\Property(property: 'versionId', type: 'string'),
            new OA\Property(
                property: 'lastUpdated',
                type: 'string',
                format: 'date-time'
            ),
        ]
    )]
    public ?object $meta = null;
}
