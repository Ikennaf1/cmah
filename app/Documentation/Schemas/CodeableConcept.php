<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CodeableConcept',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'coding',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Coding'
            )
        ),
        new OA\Property(
            property: 'text',
            type: 'string',
            example: 'Invalid patient information'
        )
    ],
    additionalProperties: true
)]
class CodeableConcept
{
}
