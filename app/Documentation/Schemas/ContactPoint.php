<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ContactPoint',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'system',
            type: 'string',
            enum: ['phone', 'fax', 'email', 'pager', 'url', 'sms', 'other']
        ),
        new OA\Property(
            property: 'value',
            type: 'string',
            example: '+2348012345678'
        ),
        new OA\Property(
            property: 'use',
            type: 'string',
            enum: ['home', 'work', 'temp', 'old', 'mobile']
        ),
        new OA\Property(
            property: 'rank',
            type: 'integer',
            example: 1
        )
    ],
    additionalProperties: true
)]
class ContactPoint
{
}
