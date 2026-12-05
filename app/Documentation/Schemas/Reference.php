<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Reference',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'reference',
            type: 'string',
            example: 'Patient/123'
        ),
        new OA\Property(
            property: 'type',
            type: 'string',
            example: 'Patient'
        ),
        new OA\Property(
            property: 'identifier',
            ref: '#/components/schemas/Identifier'
        ),
        new OA\Property(
            property: 'display',
            type: 'string',
            example: 'John Doe'
        )
    ],
    additionalProperties: true
)]
class Reference
{
}
