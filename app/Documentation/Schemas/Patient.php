<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Patient',
    type: 'object',
    required: ['resourceType'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['Patient'],
            example: 'Patient'
        ),

        new OA\Property(
            property: 'id',
            type: 'string',
            example: 'patient-123'
        ),

        new OA\Property(
            property: 'meta',
            ref: '#/components/schemas/Meta'
        ),

        new OA\Property(
            property: 'identifier',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Identifier'
            )
        ),

        new OA\Property(
            property: 'active',
            type: 'boolean',
            example: true
        ),

        new OA\Property(
            property: 'name',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/HumanName'
            )
        ),

        new OA\Property(
            property: 'telecom',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/ContactPoint'
            )
        ),

        new OA\Property(
            property: 'gender',
            type: 'string',
            enum: ['male', 'female', 'other', 'unknown']
        ),

        new OA\Property(
            property: 'birthDate',
            type: 'string',
            format: 'date',
            example: '1990-05-15'
        ),

        new OA\Property(
            property: 'managingOrganization',
            ref: '#/components/schemas/Reference'
        )
    ],
    additionalProperties: true
)]
class Patient
{
}
