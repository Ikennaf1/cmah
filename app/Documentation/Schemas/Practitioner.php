<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Practitioner',
    type: 'object',
    required: ['resourceType'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['Practitioner'],
            example: 'Practitioner'
        ),
        new OA\Property(
            property: 'id',
            type: 'string',
            description: 'Logical FHIR resource ID.'
        ),
        new OA\Property(
            property: 'meta',
            ref: '#/components/schemas/Meta'
        ),
        new OA\Property(
            property: 'implicitRules',
            type: 'string',
            format: 'uri'
        ),
        new OA\Property(
            property: 'language',
            type: 'string',
            description: 'BCP 47 language code.'
        ),
        new OA\Property(
            property: 'text',
            type: 'object',
            description: 'Narrative text.',
            additionalProperties: true
        ),
        new OA\Property(
            property: 'contained',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                additionalProperties: true
            )
        ),
        new OA\Property(
            property: 'extension',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                additionalProperties: true
            )
        ),
        new OA\Property(
            property: 'modifierExtension',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                additionalProperties: true
            )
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
            description: 'Whether the practitioner record is active.',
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
            property: 'address',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Address'
            )
        ),
        new OA\Property(
            property: 'gender',
            type: 'string',
            enum: ['male', 'female', 'other', 'unknown'],
            nullable: true
        ),
        new OA\Property(
            property: 'birthDate',
            type: 'string',
            format: 'date',
            example: '1985-06-15'
        ),
        new OA\Property(
            property: 'photo',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Attachment'
            )
        ),
        new OA\Property(
            property: 'qualification',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'id',
                        type: 'string'
                    ),
                    new OA\Property(
                        property: 'extension',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            additionalProperties: true
                        )
                    ),
                    new OA\Property(
                        property: 'modifierExtension',
                        type: 'array',
                        items: new OA\Items(
                            type: 'object',
                            additionalProperties: true
                        )
                    ),
                    new OA\Property(
                        property: 'identifier',
                        type: 'array',
                        items: new OA\Items(
                            ref: '#/components/schemas/Identifier'
                        )
                    ),
                    new OA\Property(
                        property: 'code',
                        ref: '#/components/schemas/CodeableConcept'
                    ),
                    new OA\Property(
                        property: 'period',
                        ref: '#/components/schemas/Period'
                    ),
                    new OA\Property(
                        property: 'issuer',
                        ref: '#/components/schemas/Reference'
                    )
                ],
                required: ['code'],
                additionalProperties: true
            )
        ),
        new OA\Property(
            property: 'communication',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/CodeableConcept'
            )
        )
    ],
    additionalProperties: true
)]
class Practitioner
{
}
