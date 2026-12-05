<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Coding',
    type: 'object',
    properties: [
        new OA\Property(property: 'system', type: 'string', format: 'uri'),
        new OA\Property(property: 'version', type: 'string'),
        new OA\Property(property: 'code', type: 'string'),
        new OA\Property(property: 'display', type: 'string'),
        new OA\Property(property: 'userSelected', type: 'boolean')
    ],
    additionalProperties: true
)]
class Coding
{
}
