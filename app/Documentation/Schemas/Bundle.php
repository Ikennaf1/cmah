<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Bundle',
    type: 'object',
    required: ['resourceType', 'type'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['Bundle'],
            example: 'Bundle'
        ),
        new OA\Property(
            property: 'id',
            type: 'string',
            example: 'bundle-123'
        ),
        new OA\Property(
            property: 'type',
            type: 'string',
            enum: [
                'document',
                'message',
                'transaction',
                'transaction-response',
                'batch',
                'batch-response',
                'history',
                'searchset',
                'collection'
            ],
            example: 'searchset'
        ),
        new OA\Property(
            property: 'total',
            type: 'integer',
            example: 2,
            description: 'Total number of matching resources.'
        ),
        new OA\Property(
            property: 'link',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'relation',
                        type: 'string',
                        example: 'self'
                    ),
                    new OA\Property(
                        property: 'url',
                        type: 'string',
                        format: 'uri',
                        example: 'https://example.com/api/fhir/R4/Patient'
                    )
                ],
                required: ['relation', 'url'],
                additionalProperties: true
            )
        ),
        new OA\Property(
            property: 'entry',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'fullUrl',
                        type: 'string',
                        format: 'uri',
                        example: 'https://example.com/api/fhir/R4/Patient/123'
                    ),
                    new OA\Property(
                        property: 'resource',
                        ref: '#/components/schemas/Patient'
                    ),
                    new OA\Property(
                        property: 'search',
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'mode',
                                type: 'string',
                                enum: ['match', 'include', 'outcome'],
                                example: 'match'
                            ),
                            new OA\Property(
                                property: 'score',
                                type: 'number',
                                example: 1.0
                            )
                        ],
                        additionalProperties: true
                    )
                ],
                additionalProperties: true
            )
        )
    ],
    additionalProperties: true
)]
class Bundle
{
}
