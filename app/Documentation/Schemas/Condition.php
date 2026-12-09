<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Condition',
    type: 'object',
    required: ['resourceType', 'subject'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            example: 'Condition'
        ),
        new OA\Property(
            property: 'id',
            type: 'string',
            example: '550e8400-e29b-41d4-a716-446655440000'
        ),
        new OA\Property(
            property: 'clinicalStatus',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'coding',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'system',
                                type: 'string',
                                example: 'http://terminology.hl7.org/CodeSystem/condition-clinical'
                            ),
                            new OA\Property(
                                property: 'code',
                                type: 'string',
                                example: 'active'
                            ),
                            new OA\Property(
                                property: 'display',
                                type: 'string',
                                example: 'Active'
                            ),
                        ]
                    )
                ),
            ]
        ),
        new OA\Property(
            property: 'verificationStatus',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'coding',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'system',
                                type: 'string',
                                example: 'http://terminology.hl7.org/CodeSystem/condition-ver-status'
                            ),
                            new OA\Property(
                                property: 'code',
                                type: 'string',
                                example: 'confirmed'
                            ),
                            new OA\Property(
                                property: 'display',
                                type: 'string',
                                example: 'Confirmed'
                            ),
                        ]
                    )
                ),
            ]
        ),
        new OA\Property(
            property: 'category',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'coding',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'system',
                                    type: 'string',
                                    example: 'http://terminology.hl7.org/CodeSystem/condition-category'
                                ),
                                new OA\Property(
                                    property: 'code',
                                    type: 'string',
                                    example: 'problem-list-item'
                                ),
                                new OA\Property(
                                    property: 'display',
                                    type: 'string',
                                    example: 'Problem List Item'
                                ),
                            ]
                        )
                    ),
                ]
            )
        ),
        new OA\Property(
            property: 'code',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'coding',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'system',
                                type: 'string',
                                example: 'http://snomed.info/sct'
                            ),
                            new OA\Property(
                                property: 'code',
                                type: 'string',
                                example: '44054006'
                            ),
                            new OA\Property(
                                property: 'display',
                                type: 'string',
                                example: 'Diabetes mellitus type 2'
                            ),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'text',
                    type: 'string',
                    example: 'Type 2 diabetes mellitus'
                ),
            ]
        ),
        new OA\Property(
            property: 'subject',
            type: 'object',
            required: ['reference'],
            properties: [
                new OA\Property(
                    property: 'reference',
                    type: 'string',
                    example: 'Patient/550e8400-e29b-41d4-a716-446655440001'
                ),
            ]
        ),
        new OA\Property(
            property: 'encounter',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'reference',
                    type: 'string',
                    example: 'Encounter/550e8400-e29b-41d4-a716-446655440002'
                ),
            ]
        ),
        new OA\Property(
            property: 'onsetDateTime',
            type: 'string',
            format: 'date-time',
            example: '2026-11-30T10:00:00+01:00'
        ),
        new OA\Property(
            property: 'recordedDate',
            type: 'string',
            format: 'date-time',
            example: '2026-11-30T10:30:00+01:00'
        ),
    ],
    example: [
        'resourceType' => 'Condition',
        'clinicalStatus' => [
            'coding' => [
                [
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                    'code' => 'active',
                    'display' => 'Active',
                ],
            ],
        ],
        'verificationStatus' => [
            'coding' => [
                [
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                    'code' => 'confirmed',
                    'display' => 'Confirmed',
                ],
            ],
        ],
        'category' => [
            [
                'coding' => [
                    [
                        'system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                        'code' => 'problem-list-item',
                        'display' => 'Problem List Item',
                    ],
                ],
            ],
        ],
        'code' => [
            'coding' => [
                [
                    'system' => 'http://snomed.info/sct',
                    'code' => '44054006',
                    'display' => 'Diabetes mellitus type 2',
                ],
            ],
            'text' => 'Type 2 diabetes mellitus',
        ],
        'subject' => [
            'reference' => 'Patient/550e8400-e29b-41d4-a716-446655440001',
        ],
        'encounter' => [
            'reference' => 'Encounter/550e8400-e29b-41d4-a716-446655440002',
        ],
        'onsetDateTime' => '2026-11-30T10:00:00+01:00',
        'recordedDate' => '2026-11-30T10:30:00+01:00',
    ]
)]
class Condition
{
}
