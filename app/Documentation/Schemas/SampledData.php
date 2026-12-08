<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SampledData',
    type: 'object',
    required: ['origin', 'period', 'dimensions'],
    properties: [
        new OA\Property(property: 'origin', ref: '#/components/schemas/Quantity'),
        new OA\Property(property: 'period', type: 'number', format: 'double'),
        new OA\Property(property: 'factor', type: 'number', format: 'double'),
        new OA\Property(property: 'lowerLimit', type: 'number', format: 'double'),
        new OA\Property(property: 'upperLimit', type: 'number', format: 'double'),
        new OA\Property(property: 'dimensions', type: 'integer', format: 'int32'),
        new OA\Property(property: 'data', type: 'string')
    ],
    additionalProperties: true
)]
class SampledData {}
