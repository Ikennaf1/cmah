<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UserCreate',
    type: 'object',
    required: ['name', 'email', 'password', 'password_confirmation'],
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'Ikenna'
        ),

        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        ),

        new OA\Property(
            property: 'password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'password_confirmation',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'device_name',
            type: 'string',
            example: 'HP ENVY DV7'
        )
    ],
    additionalProperties: false
)]
class UserCreate
{
}
