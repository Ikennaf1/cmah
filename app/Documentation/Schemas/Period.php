<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Period',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'start',
            type: 'string',
            format: 'dateTime'
        ),
        new OA\Property(
            property: 'end',
            type: 'string',
            format: 'dateTime'
        )
    ],
    additionalProperties: true
)]
class Period
{
}
