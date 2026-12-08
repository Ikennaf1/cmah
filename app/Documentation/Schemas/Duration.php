<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Duration',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string'),
        new OA\Property(
            property: 'extension',
            type: 'array',
            items: new OA\Items(type: 'object')
        ),
        new OA\Property(property: 'value', type: 'number', format: 'double'),
        new OA\Property(
            property: 'comparator',
            type: 'string',
            enum: ['<', '<=', '>=', '>']
        ),
        new OA\Property(property: 'unit', type: 'string'),
        new OA\Property(property: 'system', type: 'string', format: 'uri'),
        new OA\Property(property: 'code', type: 'string')
    ],
    additionalProperties: true
)]
class Duration {}
