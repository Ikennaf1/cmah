<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'HumanName',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'use',
            type: 'string',
            example: 'official'
        ),
        new OA\Property(
            property: 'text',
            type: 'string',
            example: 'John Michael Doe'
        ),
        new OA\Property(
            property: 'family',
            type: 'string',
            example: 'Doe'
        ),
        new OA\Property(
            property: 'given',
            type: 'array',
            items: new OA\Items(type: 'string'),
            example: ['John', 'Michael']
        ),
        new OA\Property(
            property: 'prefix',
            type: 'array',
            items: new OA\Items(type: 'string'),
            example: ['Mr']
        ),
        new OA\Property(
            property: 'suffix',
            type: 'array',
            items: new OA\Items(type: 'string')
        )
    ],
    additionalProperties: true
)]
class HumanName
{
}
