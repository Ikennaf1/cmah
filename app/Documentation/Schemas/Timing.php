<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Timing',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'event',
            type: 'array',
            items: new OA\Items(type: 'string')
        ),

        new OA\Property(
            property: 'repeat',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'boundsDuration',
                    ref: '#/components/schemas/Duration'
                ),
                new OA\Property(
                    property: 'boundsRange',
                    ref: '#/components/schemas/Range'
                ),
                new OA\Property(
                    property: 'boundsPeriod',
                    ref: '#/components/schemas/Period'
                ),
                new OA\Property(property: 'count', type: 'integer'),
                new OA\Property(property: 'countMax', type: 'integer'),
                new OA\Property(property: 'duration', type: 'number', format: 'double'),
                new OA\Property(property: 'durationMax', type: 'number', format: 'double'),

                new OA\Property(
                    property: 'durationUnit',
                    type: 'string',
                    enum: ['s', 'min', 'h', 'd', 'wk', 'mo', 'a']
                ),

                new OA\Property(property: 'frequency', type: 'integer'),
                new OA\Property(property: 'frequencyMax', type: 'integer'),
                new OA\Property(property: 'period', type: 'number', format: 'double'),
                new OA\Property(property: 'periodMax', type: 'number', format: 'double'),

                new OA\Property(
                    property: 'periodUnit',
                    type: 'string',
                    enum: ['s', 'min', 'h', 'd', 'wk', 'mo', 'a']
                ),

                new OA\Property(
                    property: 'dayOfWeek',
                    type: 'array',
                    items: new OA\Items(
                        type: 'string',
                        enum: ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
                    )
                ),

                new OA\Property(
                    property: 'timeOfDay',
                    type: 'array',
                    items: new OA\Items(type: 'string', format: 'time')
                ),

                new OA\Property(
                    property: 'when',
                    type: 'array',
                    items: new OA\Items(
                        type: 'string',
                        enum: [
                            'MORN', 'MORN.early', 'MORN.late',
                            'NOON', 'AFT', 'AFT.early', 'AFT.late',
                            'EVE', 'EVE.early', 'EVE.late',
                            'NIGHT', 'PHS', 'HS',
                            'WAKE', 'C', 'CM', 'CD',
                            'CV', 'AC', 'ACM', 'ACD',
                            'ACV', 'PC', 'PCM', 'PCD', 'PCV'
                        ]
                    )
                ),

                new OA\Property(
                    property: 'offset',
                    type: 'integer',
                    format: 'int32'
                )
            ],
            additionalProperties: true
        ),

        new OA\Property(
            property: 'code',
            ref: '#/components/schemas/CodeableConcept'
        )
    ],
    additionalProperties: true
)]
class Timing {}
