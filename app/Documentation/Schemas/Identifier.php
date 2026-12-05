<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Identifier',
    type: 'object',
    description: 'FHIR R4 Identifier',
    properties: [
        new OA\Property(
            property: 'use',
            type: 'string',
            enum: ['usual', 'official', 'temp', 'secondary', 'old']
        ),
        new OA\Property(
            property: 'system',
            type: 'string',
            format: 'uri',
            example: 'https://hospital.example.com/patient-ids'
        ),
        new OA\Property(
            property: 'value',
            type: 'string',
            example: 'PAT-000123'
        ),
        new OA\Property(
            property: 'assigner',
            ref: '#/components/schemas/Reference'
        )
    ],
    additionalProperties: true
)]
class Identifier
{
}
