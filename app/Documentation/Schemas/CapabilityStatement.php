<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CapabilityStatement',
    type: 'object',
    required: ['resourceType', 'status', 'date', 'kind', 'fhirVersion', 'format'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['CapabilityStatement'],
            example: 'CapabilityStatement'
        ),
        new OA\Property(
            property: 'id',
            type: 'string',
            example: 'server-capabilities'
        ),
        new OA\Property(
            property: 'url',
            type: 'string',
            format: 'uri',
            example: 'https://example.com/fhir/CapabilityStatement'
        ),
        new OA\Property(
            property: 'version',
            type: 'string',
            example: '1.0.0'
        ),
        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'HealthcareFHIRServer'
        ),
        new OA\Property(
            property: 'title',
            type: 'string',
            example: 'Healthcare FHIR R4 Server'
        ),
        new OA\Property(
            property: 'status',
            type: 'string',
            enum: ['draft', 'active', 'retired', 'unknown'],
            example: 'active'
        ),
        new OA\Property(
            property: 'experimental',
            type: 'boolean',
            example: false
        ),
        new OA\Property(
            property: 'date',
            type: 'string',
            format: 'date-time',
            example: '2026-12-04T10:00:00Z'
        ),
        new OA\Property(
            property: 'publisher',
            type: 'string',
            example: 'Healthcare API'
        ),
        new OA\Property(
            property: 'kind',
            type: 'string',
            enum: ['instance', 'capability', 'requirements'],
            example: 'instance'
        ),
        new OA\Property(
            property: 'fhirVersion',
            type: 'string',
            enum: ['4.0.1'],
            example: '4.0.1'
        ),
        new OA\Property(
            property: 'format',
            type: 'array',
            items: new OA\Items(type: 'string'),
            example: ['application/fhir+json']
        ),
        new OA\Property(
            property: 'rest',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'mode',
                        type: 'string',
                        enum: ['client', 'server'],
                        example: 'server'
                    ),
                    new OA\Property(
                        property: 'documentation',
                        type: 'string'
                    ),
                    new OA\Property(
                        property: 'security',
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'cors',
                                type: 'boolean',
                                example: true
                            ),
                            new OA\Property(
                                property: 'service',
                                type: 'array',
                                items: new OA\Items(
                                    ref: '#/components/schemas/CodeableConcept'
                                )
                            ),
                            new OA\Property(
                                property: 'description',
                                type: 'string'
                            )
                        ],
                        additionalProperties: true
                    ),
                    new OA\Property(
                        property: 'resource',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'type',
                                    type: 'string',
                                    example: 'Patient'
                                ),
                                new OA\Property(
                                    property: 'profile',
                                    type: 'string',
                                    format: 'uri'
                                ),
                                new OA\Property(
                                    property: 'interaction',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(
                                                property: 'code',
                                                type: 'string',
                                                enum: [
                                                    'read',
                                                    'vread',
                                                    'update',
                                                    'patch',
                                                    'delete',
                                                    'history-instance',
                                                    'history-type',
                                                    'create',
                                                    'search-type'
                                                ]
                                            ),
                                            new OA\Property(
                                                property: 'documentation',
                                                type: 'string'
                                            )
                                        ],
                                        required: ['code'],
                                        additionalProperties: true
                                    )
                                ),
                                new OA\Property(
                                    property: 'versioning',
                                    type: 'string',
                                    enum: [
                                        'no-version',
                                        'versioned',
                                        'versioned-update'
                                    ]
                                ),
                                new OA\Property(
                                    property: 'readHistory',
                                    type: 'boolean'
                                ),
                                new OA\Property(
                                    property: 'updateCreate',
                                    type: 'boolean'
                                ),
                                new OA\Property(
                                    property: 'conditionalCreate',
                                    type: 'boolean'
                                ),
                                new OA\Property(
                                    property: 'searchParam',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(
                                                property: 'name',
                                                type: 'string'
                                            ),
                                            new OA\Property(
                                                property: 'type',
                                                type: 'string'
                                            ),
                                            new OA\Property(
                                                property: 'documentation',
                                                type: 'string'
                                            )
                                        ],
                                        required: ['name', 'type'],
                                        additionalProperties: true
                                    )
                                )
                            ],
                            required: ['type'],
                            additionalProperties: true
                        )
                    ),
                    new OA\Property(
                        property: 'interaction',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'code',
                                    type: 'string',
                                    example: 'search-system'
                                ),
                                new OA\Property(
                                    property: 'documentation',
                                    type: 'string'
                                )
                            ],
                            required: ['code'],
                            additionalProperties: true
                        )
                    )
                ],
                required: ['mode'],
                additionalProperties: true
            )
        )
    ],
    additionalProperties: true
)]
class CapabilityStatement
{
}
