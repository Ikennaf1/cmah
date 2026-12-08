<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Observation',
    type: 'object',
    required: ['resourceType', 'status', 'code'],
    example: [
        'resourceType' => 'Observation',
        'status' => 'final',
        'code' => [
            'text' => 'Body temperature',
        ],
        'subject' => [
            'reference' => 'Patient/4c6a7761-dd7e-4c46-a483-e082238cb647',
        ],
        'effectiveDateTime' => '2026-12-08T09:00:00Z',
        'valueQuantity' => [
            'value' => 37.2,
            'unit' => '°C',
            'system' => 'http://unitsofmeasure.org',
            'code' => 'Cel',
        ],
    ],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['Observation']
        ),
        new OA\Property(property: 'id', type: 'string', maxLength: 64),
        new OA\Property(property: 'meta', ref: '#/components/schemas/Meta'),
        new OA\Property(property: 'implicitRules', type: 'string', format: 'uri'),
        new OA\Property(property: 'language', type: 'string'),

        new OA\Property(
            property: 'text',
            type: 'object',
            properties: [
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'div', type: 'string')
            ],
            additionalProperties: true
        ),

        new OA\Property(
            property: 'contained',
            type: 'array',
            items: new OA\Items(type: 'object')
        ),
        new OA\Property(
            property: 'extension',
            type: 'array',
            items: new OA\Items(type: 'object')
        ),
        new OA\Property(
            property: 'modifierExtension',
            type: 'array',
            items: new OA\Items(type: 'object')
        ),

        new OA\Property(
            property: 'identifier',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Identifier')
        ),

        new OA\Property(
            property: 'basedOn',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        new OA\Property(
            property: 'partOf',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        new OA\Property(
            property: 'status',
            type: 'string',
            enum: [
                'registered',
                'preliminary',
                'final',
                'amended',
                'corrected',
                'cancelled',
                'entered-in-error',
                'unknown'
            ]
        ),

        new OA\Property(
            property: 'category',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/CodeableConcept')
        ),

        new OA\Property(
            property: 'code',
            ref: '#/components/schemas/CodeableConcept'
        ),

        new OA\Property(
            property: 'subject',
            ref: '#/components/schemas/Reference'
        ),

        new OA\Property(
            property: 'focus',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        new OA\Property(
            property: 'encounter',
            ref: '#/components/schemas/Reference'
        ),

        // effective[x]
        new OA\Property(
            property: 'effectiveDateTime',
            type: 'string'
        ),
        new OA\Property(
            property: 'effectivePeriod',
            ref: '#/components/schemas/Period'
        ),
        new OA\Property(
            property: 'effectiveTiming',
            ref: '#/components/schemas/Timing'
        ),
        new OA\Property(
            property: 'effectiveInstant',
            type: 'string',
            format: 'date-time'
        ),

        new OA\Property(
            property: 'issued',
            type: 'string',
            format: 'date-time'
        ),

        new OA\Property(
            property: 'performer',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        // value[x]
        new OA\Property(
            property: 'valueQuantity',
            ref: '#/components/schemas/Quantity'
        ),
        new OA\Property(
            property: 'valueCodeableConcept',
            ref: '#/components/schemas/CodeableConcept'
        ),
        new OA\Property(
            property: 'valueString',
            type: 'string'
        ),
        new OA\Property(
            property: 'valueBoolean',
            type: 'boolean'
        ),
        new OA\Property(
            property: 'valueInteger',
            type: 'integer',
            format: 'int32'
        ),
        new OA\Property(
            property: 'valueRange',
            ref: '#/components/schemas/Range'
        ),
        new OA\Property(
            property: 'valueRatio',
            ref: '#/components/schemas/Ratio'
        ),
        new OA\Property(
            property: 'valueSampledData',
            ref: '#/components/schemas/SampledData'
        ),
        new OA\Property(
            property: 'valueTime',
            type: 'string',
            format: 'time'
        ),
        new OA\Property(
            property: 'valueDateTime',
            type: 'string'
        ),
        new OA\Property(
            property: 'valuePeriod',
            ref: '#/components/schemas/Period'
        ),

        new OA\Property(
            property: 'dataAbsentReason',
            ref: '#/components/schemas/CodeableConcept'
        ),

        new OA\Property(
            property: 'interpretation',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/CodeableConcept')
        ),

        new OA\Property(
            property: 'note',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'id', type: 'string'),
                    new OA\Property(
                        property: 'authorReference',
                        ref: '#/components/schemas/Reference'
                    ),
                    new OA\Property(
                        property: 'authorString',
                        type: 'string'
                    ),
                    new OA\Property(
                        property: 'time',
                        type: 'string',
                        format: 'date-time'
                    ),
                    new OA\Property(
                        property: 'text',
                        type: 'string'
                    )
                ],
                additionalProperties: true
            )
        ),

        new OA\Property(
            property: 'bodySite',
            ref: '#/components/schemas/CodeableConcept'
        ),

        new OA\Property(
            property: 'method',
            ref: '#/components/schemas/CodeableConcept'
        ),

        new OA\Property(
            property: 'specimen',
            ref: '#/components/schemas/Reference'
        ),

        new OA\Property(
            property: 'device',
            ref: '#/components/schemas/Reference'
        ),

        new OA\Property(
            property: 'referenceRange',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'low',
                        ref: '#/components/schemas/Quantity'
                    ),
                    new OA\Property(
                        property: 'high',
                        ref: '#/components/schemas/Quantity'
                    ),
                    new OA\Property(
                        property: 'type',
                        ref: '#/components/schemas/CodeableConcept'
                    ),
                    new OA\Property(
                        property: 'appliesTo',
                        type: 'array',
                        items: new OA\Items(
                            ref: '#/components/schemas/CodeableConcept'
                        )
                    ),
                    new OA\Property(
                        property: 'age',
                        ref: '#/components/schemas/Range'
                    ),
                    new OA\Property(
                        property: 'text',
                        type: 'string'
                    )
                ],
                additionalProperties: true
            )
        ),

        new OA\Property(
            property: 'hasMember',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        new OA\Property(
            property: 'derivedFrom',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Reference')
        ),

        new OA\Property(
            property: 'component',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                required: ['code'],
                properties: [
                    new OA\Property(property: 'id', type: 'string'),

                    new OA\Property(
                        property: 'extension',
                        type: 'array',
                        items: new OA\Items(type: 'object')
                    ),

                    new OA\Property(
                        property: 'modifierExtension',
                        type: 'array',
                        items: new OA\Items(type: 'object')
                    ),

                    new OA\Property(
                        property: 'code',
                        ref: '#/components/schemas/CodeableConcept'
                    ),

                    new OA\Property(
                        property: 'valueQuantity',
                        ref: '#/components/schemas/Quantity'
                    ),
                    new OA\Property(
                        property: 'valueCodeableConcept',
                        ref: '#/components/schemas/CodeableConcept'
                    ),
                    new OA\Property(
                        property: 'valueString',
                        type: 'string'
                    ),
                    new OA\Property(
                        property: 'valueBoolean',
                        type: 'boolean'
                    ),
                    new OA\Property(
                        property: 'valueInteger',
                        type: 'integer'
                    ),
                    new OA\Property(
                        property: 'valueRange',
                        ref: '#/components/schemas/Range'
                    ),
                    new OA\Property(
                        property: 'valueRatio',
                        ref: '#/components/schemas/Ratio'
                    ),
                    new OA\Property(
                        property: 'valueSampledData',
                        ref: '#/components/schemas/SampledData'
                    ),
                    new OA\Property(
                        property: 'valueTime',
                        type: 'string',
                        format: 'time'
                    ),
                    new OA\Property(
                        property: 'valueDateTime',
                        type: 'string'
                    ),
                    new OA\Property(
                        property: 'valuePeriod',
                        ref: '#/components/schemas/Period'
                    ),

                    new OA\Property(
                        property: 'dataAbsentReason',
                        ref: '#/components/schemas/CodeableConcept'
                    ),

                    new OA\Property(
                        property: 'interpretation',
                        type: 'array',
                        items: new OA\Items(
                            ref: '#/components/schemas/CodeableConcept'
                        )
                    ),

                    new OA\Property(
                        property: 'referenceRange',
                        type: 'array',
                        items: new OA\Items(type: 'object')
                    )
                ],
                additionalProperties: true
            )
        )
    ],
    additionalProperties: true
)]
class Observation {}
