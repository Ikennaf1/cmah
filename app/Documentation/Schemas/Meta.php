<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Meta',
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
            example: '2026-12-04T10:30:00Z'
        ),
        new OA\Property(
            property: 'profile',
            type: 'array',
            items: new OA\Items(type: 'string', format: 'uri')
        ),
        new OA\Property(
            property: 'security',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Coding'
            )
        ),
        new OA\Property(
            property: 'tag',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Coding'
            )
        )
    ],
    additionalProperties: true
)]
class Meta
{
}
