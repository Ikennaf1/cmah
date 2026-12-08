<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Range',
    type: 'object',
    properties: [
        new OA\Property(property: 'low', ref: '#/components/schemas/Quantity'),
        new OA\Property(property: 'high', ref: '#/components/schemas/Quantity')
    ],
    additionalProperties: true
)]
class Range {}
