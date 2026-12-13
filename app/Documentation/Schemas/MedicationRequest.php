<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

// #[OA\Schema(
//     schema: 'MedicationRequest',
//     type: 'object',
//     required: [
//         'resourceType',
//         'status',
//         'intent',
//         'subject',
//     ],
//     oneOf: [
//         new OA\Schema(
//             required: ['medicationCodeableConcept']
//         ),
//         new OA\Schema(
//             required: ['medicationReference']
//         ),
//     ],
//     properties: [

//         /*
//         |--------------------------------------------------------------------------
//         | Resource identification
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'resourceType',
//             type: 'string',
//             enum: ['MedicationRequest']
//         ),

//         new OA\Property(
//             property: 'id',
//             type: 'string'
//         ),

//         new OA\Property(
//             property: 'meta',
//             ref: '#/components/schemas/Meta'
//         ),

//         new OA\Property(
//             property: 'identifier',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Identifier'
//             )
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Status and intent
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'status',
//             type: 'string',
//             enum: [
//                 'active',
//                 'on-hold',
//                 'cancelled',
//                 'completed',
//                 'entered-in-error',
//                 'stopped',
//                 'draft',
//                 'unknown',
//             ]
//         ),

//         new OA\Property(
//             property: 'statusReason',
//             ref: '#/components/schemas/CodeableConcept'
//         ),

//         new OA\Property(
//             property: 'intent',
//             type: 'string',
//             enum: [
//                 'proposal',
//                 'plan',
//                 'order',
//                 'original-order',
//                 'reflex-order',
//                 'filler-order',
//                 'instance-order',
//                 'option',
//             ]
//         ),

//         new OA\Property(
//             property: 'category',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/CodeableConcept'
//             )
//         ),

//         new OA\Property(
//             property: 'priority',
//             type: 'string',
//             enum: [
//                 'routine',
//                 'urgent',
//                 'asap',
//                 'stat',
//             ]
//         ),

//         new OA\Property(
//             property: 'doNotPerform',
//             type: 'boolean'
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Reported [x]
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'reportedBoolean',
//             type: 'boolean'
//         ),

//         new OA\Property(
//             property: 'reportedReference',
//             ref: '#/components/schemas/Reference'
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Medication [x]
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'medicationCodeableConcept',
//             ref: '#/components/schemas/CodeableConcept'
//         ),

//         new OA\Property(
//             property: 'medicationReference',
//             ref: '#/components/schemas/Reference'
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Patient and encounter
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'subject',
//             ref: '#/components/schemas/Reference'
//         ),

//         new OA\Property(
//             property: 'encounter',
//             ref: '#/components/schemas/Reference'
//         ),

//         new OA\Property(
//             property: 'supportingInformation',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Requester and performer
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'requester',
//             ref: '#/components/schemas/Reference'
//         ),

//         new OA\Property(
//             property: 'performer',
//             ref: '#/components/schemas/Reference'
//         ),

//         new OA\Property(
//             property: 'performerType',
//             ref: '#/components/schemas/CodeableConcept'
//         ),

//         new OA\Property(
//             property: 'recorder',
//             ref: '#/components/schemas/Reference'
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Dates and reasons
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'authoredOn',
//             type: 'string',
//             format: 'date-time'
//         ),

//         new OA\Property(
//             property: 'reasonCode',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/CodeableConcept'
//             )
//         ),

//         new OA\Property(
//             property: 'reasonReference',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Supporting order information
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'instantiatesCanonical',
//             type: 'array',
//             items: new OA\Items(type: 'string')
//         ),

//         new OA\Property(
//             property: 'instantiatesUri',
//             type: 'array',
//             items: new OA\Items(type: 'string')
//         ),

//         new OA\Property(
//             property: 'basedOn',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         new OA\Property(
//             property: 'groupIdentifier',
//             ref: '#/components/schemas/Identifier'
//         ),

//         new OA\Property(
//             property: 'courseOfTherapyType',
//             ref: '#/components/schemas/CodeableConcept'
//         ),

//         new OA\Property(
//             property: 'insurance',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Dosage instructions
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'dosageInstruction',
//             type: 'array',
//             items: new OA\Items(
//                 type: 'object'
//             )
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Dispensing
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'dispenseRequest',
//             type: 'object'
//         ),

//         new OA\Property(
//             property: 'substitution',
//             type: 'object'
//         ),

//         new OA\Property(
//             property: 'priorPrescription',
//             ref: '#/components/schemas/Reference'
//         ),

//         /*
//         |--------------------------------------------------------------------------
//         | Notes and event history
//         |--------------------------------------------------------------------------
//         */

//         new OA\Property(
//             property: 'detectedIssue',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         new OA\Property(
//             property: 'eventHistory',
//             type: 'array',
//             items: new OA\Items(
//                 ref: '#/components/schemas/Reference'
//             )
//         ),

//         new OA\Property(
//             property: 'note',
//             type: 'array',
//             items: new OA\Items(
//                 type: 'object'
//             )
//         ),
//     ]
// )]

#[OA\Schema(
    schema: 'MedicationRequest',
    type: 'object',
    required: [
        'resourceType',
        'status',
        'intent',
        'subject',
    ],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['MedicationRequest']
        ),
        new OA\Property(
            property: 'status',
            type: 'string',
            enum: [
                'active',
                'on-hold',
                'cancelled',
                'completed',
                'entered-in-error',
                'stopped',
                'draft',
                'unknown',
            ]
        ),
        new OA\Property(
            property: 'intent',
            type: 'string',
            enum: [
                'proposal',
                'plan',
                'order',
                'original-order',
                'reflex-order',
                'filler-order',
                'instance-order',
                'option',
            ]
        ),
        new OA\Property(
            property: 'subject',
            ref: '#/components/schemas/Reference'
        ),
    ]
)]
class MedicationRequest
{
}
