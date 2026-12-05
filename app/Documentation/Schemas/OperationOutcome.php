<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OperationOutcome',
    type: 'object',
    description: 'FHIR R4 OperationOutcome resource. Contains information about errors, warnings, and informational messages generated during an API operation.',
    required: ['resourceType', 'issue'],
    properties: [
        new OA\Property(
            property: 'resourceType',
            type: 'string',
            enum: ['OperationOutcome'],
            example: 'OperationOutcome'
        ),

        new OA\Property(
            property: 'id',
            type: 'string',
            description: 'Logical ID of the resource.',
            example: 'outcome-123'
        ),

        new OA\Property(
            property: 'meta',
            ref: '#/components/schemas/Meta'
        ),

        new OA\Property(
            property: 'issue',
            type: 'array',
            description: 'An error, warning, or information message.',
            minItems: 1,
            items: new OA\Items(
                type: 'object',
                required: ['severity', 'code'],
                properties: [
                    new OA\Property(
                        property: 'severity',
                        type: 'string',
                        enum: ['fatal', 'error', 'warning', 'information'],
                        example: 'error',
                        description: 'Severity of the issue.'
                    ),

                    new OA\Property(
                        property: 'code',
                        type: 'string',
                        enum: [
                            'invalid',
                            'structure',
                            'required',
                            'value',
                            'invariant',
                            'security',
                            'login',
                            'unknown',
                            'expired',
                            'forbidden',
                            'suppressed',
                            'processing',
                            'not-supported',
                            'duplicate',
                            'multiple-matches',
                            'not-found',
                            'deleted',
                            'too-long',
                            'code-invalid',
                            'extension',
                            'too-costly',
                            'business-rule',
                            'conflict',
                            'transient',
                            'lock-error',
                            'no-store',
                            'exception',
                            'timeout',
                            'incomplete',
                            'throttled',
                            'informational'
                        ],
                        example: 'invalid',
                        description: 'FHIR IssueType code.'
                    ),

                    new OA\Property(
                        property: 'details',
                        ref: '#/components/schemas/CodeableConcept'
                    ),

                    new OA\Property(
                        property: 'diagnostics',
                        type: 'string',
                        example: 'Patient birthDate must be a valid date.',
                        description: 'Additional diagnostic information.'
                    ),

                    new OA\Property(
                        property: 'location',
                        type: 'array',
                        description: 'Deprecated location paths identifying the issue.',
                        items: new OA\Items(type: 'string'),
                        example: ['Patient.birthDate']
                    ),

                    new OA\Property(
                        property: 'expression',
                        type: 'array',
                        description: 'FHIRPath expressions identifying the elements associated with the issue.',
                        items: new OA\Items(type: 'string'),
                        example: ['Patient.birthDate']
                    )
                ],
                additionalProperties: true
            )
        )
    ],
    additionalProperties: true
)]
class OperationOutcome
{
}
