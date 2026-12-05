<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Attachment',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'contentType',
            type: 'string',
            example: 'image/jpeg'
        ),
        new OA\Property(
            property: 'language',
            type: 'string',
            example: 'en'
        ),
        new OA\Property(
            property: 'data',
            type: 'string',
            format: 'byte',
            description: 'Base64-encoded attachment data.'
        ),
        new OA\Property(
            property: 'url',
            type: 'string',
            format: 'uri'
        ),
        new OA\Property(
            property: 'size',
            type: 'integer',
            format: 'int32'
        ),
        new OA\Property(
            property: 'hash',
            type: 'string',
            format: 'byte'
        ),
        new OA\Property(
            property: 'title',
            type: 'string'
        ),
        new OA\Property(
            property: 'creation',
            type: 'string',
            format: 'dateTime'
        ),
        new OA\Property(
            property: 'height',
            type: 'integer'
        ),
        new OA\Property(
            property: 'width',
            type: 'integer'
        ),
        new OA\Property(
            property: 'frames',
            type: 'integer'
        ),
        new OA\Property(
            property: 'duration',
            type: 'number',
            format: 'float'
        ),
        new OA\Property(
            property: 'pages',
            type: 'integer'
        )
    ],
    additionalProperties: true
)]
class Attachment
{
}
