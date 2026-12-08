<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Ratio',
    type: 'object',
    properties: [
        new OA\Property(property: 'numerator', ref: '#/components/schemas/Quantity'),
        new OA\Property(property: 'denominator', ref: '#/components/schemas/Quantity')
    ],
    additionalProperties: true
)]
class Ratio {}
