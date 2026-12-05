<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Address',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'use',
            type: 'string',
            enum: ['home', 'work', 'temp', 'old', 'billing']
        ),
        new OA\Property(
            property: 'type',
            type: 'string',
            enum: ['postal', 'physical', 'both']
        ),
        new OA\Property(
            property: 'text',
            type: 'string',
            description: 'Full textual representation of the address.'
        ),
        new OA\Property(
            property: 'line',
            type: 'array',
            items: new OA\Items(type: 'string'),
            description: 'Street name, number, direction, and other address details.'
        ),
        new OA\Property(
            property: 'city',
            type: 'string'
        ),
        new OA\Property(
            property: 'district',
            type: 'string'
        ),
        new OA\Property(
            property: 'state',
            type: 'string'
        ),
        new OA\Property(
            property: 'postalCode',
            type: 'string'
        ),
        new OA\Property(
            property: 'country',
            type: 'string'
        ),
        new OA\Property(
            property: 'period',
            ref: '#/components/schemas/Period'
        )
    ],
    additionalProperties: true
)]
class Address
{
}
