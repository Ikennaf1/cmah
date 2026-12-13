<?php

namespace App\Services\Fhir\R4;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MedicationRequestValidator
{
    public function validate(array $data): array
    {
        $validator = Validator::make($data, [

            /*
            |--------------------------------------------------------------------------
            | Resource identification
            |--------------------------------------------------------------------------
            */

            'resourceType' => [
                'required',
                'string',
                Rule::in(['MedicationRequest']),
            ],

            'id' => ['sometimes', 'string', 'max:64'],

            'meta' => ['sometimes', 'array'],
            'meta.versionId' => ['sometimes', 'string'],
            'meta.lastUpdated' => ['sometimes', 'date'],

            'identifier' => ['sometimes', 'array'],
            'identifier.*' => ['array'],

            /*
            |--------------------------------------------------------------------------
            | Status and intent
            |--------------------------------------------------------------------------
            */

            'status' => [
                'required',
                'string',
                Rule::in([
                    'active',
                    'on-hold',
                    'cancelled',
                    'completed',
                    'entered-in-error',
                    'stopped',
                    'draft',
                    'unknown',
                ]),
            ],

            'statusReason' => ['sometimes', 'array'],
            'statusReason.coding' => ['sometimes', 'array'],
            'statusReason.coding.*' => ['array'],
            'statusReason.text' => ['sometimes', 'string'],

            'intent' => [
                'required',
                'string',
                Rule::in([
                    'proposal',
                    'plan',
                    'order',
                    'original-order',
                    'reflex-order',
                    'filler-order',
                    'instance-order',
                    'option',
                ]),
            ],

            'category' => ['sometimes', 'array'],
            'category.*' => ['array'],

            'priority' => [
                'sometimes',
                'string',
                Rule::in([
                    'routine',
                    'urgent',
                    'asap',
                    'stat',
                ]),
            ],

            'doNotPerform' => ['sometimes', 'boolean'],

            /*
            |--------------------------------------------------------------------------
            | Reported [x]
            |--------------------------------------------------------------------------
            */

            'reportedBoolean' => ['sometimes', 'boolean'],

            'reportedReference' => ['sometimes', 'array'],

            'reportedReference.reference' => [
                'required_with:reportedReference',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Medication [x]
            |--------------------------------------------------------------------------
            */

            'medicationCodeableConcept' => [
                'required_without:medicationReference',
            ],

            'medicationCodeableConcept.coding' => [
                'sometimes',
                'array',
            ],

            'medicationCodeableConcept.coding.*' => [
                'array',
            ],

            'medicationCodeableConcept.text' => [
                'sometimes',
                'string',
            ],

            'medicationReference' => [
                'required_without:medicationCodeableConcept',
            ],

            'medicationReference.reference' => [
                'required_with:medicationReference',
                'string',
                'max:255',
            ],

            'medicationReference.type' => [
                'sometimes',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Subject and encounter
            |--------------------------------------------------------------------------
            */

            'subject' => ['required', 'array'],

            'subject.reference' => [
                'required',
                'string',
                'max:255',
            ],

            'subject.type' => ['sometimes', 'string'],
            'subject.identifier' => ['sometimes', 'array'],
            'subject.display' => ['sometimes', 'string'],

            'encounter' => ['sometimes', 'array'],

            'encounter.reference' => [
                'required_with:encounter',
                'string',
                'max:255',
            ],

            'encounter.type' => ['sometimes', 'string'],
            'encounter.identifier' => ['sometimes', 'array'],
            'encounter.display' => ['sometimes', 'string'],

            /*
            |--------------------------------------------------------------------------
            | Supporting information
            |--------------------------------------------------------------------------
            */

            'supportingInformation' => ['sometimes', 'array'],
            'supportingInformation.*' => ['array'],

            'supportingInformation.*.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'instantiatesCanonical' => ['sometimes', 'array'],
            'instantiatesCanonical.*' => ['string'],

            'instantiatesUri' => ['sometimes', 'array'],
            'instantiatesUri.*' => ['string'],

            'basedOn' => ['sometimes', 'array'],
            'basedOn.*' => ['array'],

            'groupIdentifier' => ['sometimes', 'array'],

            'courseOfTherapyType' => ['sometimes', 'array'],

            'insurance' => ['sometimes', 'array'],
            'insurance.*' => ['array'],

            /*
            |--------------------------------------------------------------------------
            | Requester and performer
            |--------------------------------------------------------------------------
            */

            'requester' => ['sometimes', 'array'],

            'requester.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'requester.type' => ['sometimes', 'string'],

            'performer' => ['sometimes', 'array'],

            'performer.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'performer.type' => ['sometimes', 'string'],

            'performerType' => ['sometimes', 'array'],

            'recorder' => ['sometimes', 'array'],

            'recorder.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Dates
            |--------------------------------------------------------------------------
            */

            'authoredOn' => ['sometimes', 'date'],

            /*
            |--------------------------------------------------------------------------
            | Reason
            |--------------------------------------------------------------------------
            */

            'reasonCode' => ['sometimes', 'array'],
            'reasonCode.*' => ['array'],

            'reasonReference' => ['sometimes', 'array'],
            'reasonReference.*' => ['array'],

            /*
            |--------------------------------------------------------------------------
            | Dosage instructions
            |--------------------------------------------------------------------------
            */

            'dosageInstruction' => ['sometimes', 'array'],
            'dosageInstruction.*' => ['array'],

            'dosageInstruction.*.sequence' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'dosageInstruction.*.text' => [
                'sometimes',
                'string',
            ],

            'dosageInstruction.*.additionalInstruction' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.patientInstruction' => [
                'sometimes',
                'string',
            ],

            'dosageInstruction.*.timing' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.asNeededBoolean' => [
                'sometimes',
                'boolean',
            ],

            'dosageInstruction.*.asNeededCodeableConcept' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.site' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.route' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.method' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*' => [
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.doseQuantity' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.doseQuantity.value' => [
                'sometimes',
                'numeric',
            ],

            'dosageInstruction.*.doseAndRate.*.doseRange' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.rateRatio' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.rateRange' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.rateQuantity' => [
                'sometimes',
                'array',
            ],

            'dosageInstruction.*.doseAndRate.*.rateQuantity.value' => [
                'sometimes',
                'numeric',
            ],

            /*
            |--------------------------------------------------------------------------
            | Dispense request
            |--------------------------------------------------------------------------
            */

            'dispenseRequest' => ['sometimes', 'array'],

            'dispenseRequest.initialFill' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.initialFill.quantity' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.initialFill.quantity.value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'dispenseRequest.initialFill.duration' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.initialFill.duration.value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'dispenseRequest.dispenseInterval' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.dispenseInterval.value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'dispenseRequest.validityPeriod' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.validityPeriod.start' => [
                'sometimes',
                'date',
            ],

            'dispenseRequest.validityPeriod.end' => [
                'sometimes',
                'date',
                'after_or_equal:dispenseRequest.validityPeriod.start',
            ],

            'dispenseRequest.numberOfRepeatsAllowed' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'dispenseRequest.quantity' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.quantity.value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'dispenseRequest.expectedSupplyDuration' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.expectedSupplyDuration.value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'dispenseRequest.performer' => [
                'sometimes',
                'array',
            ],

            'dispenseRequest.performer.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Substitution
            |--------------------------------------------------------------------------
            */

            'substitution' => ['sometimes', 'array'],

            'substitution.allowedBoolean' => [
                'sometimes',
                'boolean',
            ],

            'substitution.allowedCodeableConcept' => [
                'sometimes',
                'array',
            ],

            'substitution.reason' => [
                'sometimes',
                'array',
            ],

            /*
            |--------------------------------------------------------------------------
            | Notes and other references
            |--------------------------------------------------------------------------
            */

            'priorPrescription' => ['sometimes', 'array'],

            'priorPrescription.reference' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'detectedIssue' => ['sometimes', 'array'],
            'detectedIssue.*' => ['array'],

            'eventHistory' => ['sometimes', 'array'],
            'eventHistory.*' => ['array'],

            'note' => ['sometimes', 'array'],
            'note.*' => ['array'],

        ]);

        /*
        |--------------------------------------------------------------------------
        | Additional FHIR choice-element validation
        |--------------------------------------------------------------------------
        */

        $validator->after(function ($validator) use ($data) {

            // Medication [x]

            $hasMedicationConcept = array_key_exists(
                'medicationCodeableConcept',
                $data
            );

            $hasMedicationReference = array_key_exists(
                'medicationReference',
                $data
            );

            if (!$hasMedicationConcept && !$hasMedicationReference) {
                $validator->errors()->add(
                    'medicationCodeableConcept',
                    'Either medicationCodeableConcept or medicationReference is required.'
                );
            }

            if ($hasMedicationConcept && $hasMedicationReference) {
                $validator->errors()->add(
                    'medicationCodeableConcept',
                    'Only one medication choice element may be provided.'
                );
            }

            // reported [x]

            if (
                array_key_exists('reportedBoolean', $data) &&
                array_key_exists('reportedReference', $data)
            ) {
                $validator->errors()->add(
                    'reportedBoolean',
                    'Only one reported choice element may be provided.'
                );
            }

            // DosageInstruction.asNeeded [x]

            foreach ($data['dosageInstruction'] ?? [] as $index => $dosage) {

                if (
                    array_key_exists('asNeededBoolean', $dosage) &&
                    array_key_exists('asNeededCodeableConcept', $dosage)
                ) {
                    $validator->errors()->add(
                        "dosageInstruction.$index.asNeededBoolean",
                        'Only one asNeeded choice element may be provided.'
                    );
                }

                // doseAndRate.dose [x] and rate [x]

                foreach ($dosage['doseAndRate'] ?? [] as $rateIndex => $doseRate) {

                    $doseChoices = array_filter([
                        'doseQuantity',
                        'doseRange',
                    ], fn ($key) => array_key_exists($key, $doseRate));

                    if (count($doseChoices) > 1) {
                        $validator->errors()->add(
                            "dosageInstruction.$index.doseAndRate.$rateIndex",
                            'Only one dose choice element may be provided.'
                        );
                    }

                    $rateChoices = array_filter([
                        'rateRatio',
                        'rateRange',
                        'rateQuantity',
                    ], fn ($key) => array_key_exists($key, $doseRate));

                    if (count($rateChoices) > 1) {
                        $validator->errors()->add(
                            "dosageInstruction.$index.doseAndRate.$rateIndex",
                            'Only one rate choice element may be provided.'
                        );
                    }
                }
            }

            // substitution.allowed [x]

            if (isset($data['substitution'])) {

                $substitution = $data['substitution'];

                $hasAllowedBoolean = array_key_exists(
                    'allowedBoolean',
                    $substitution
                );

                $hasAllowedConcept = array_key_exists(
                    'allowedCodeableConcept',
                    $substitution
                );

                if (!$hasAllowedBoolean && !$hasAllowedConcept) {
                    $validator->errors()->add(
                        'substitution.allowedBoolean',
                        'Either allowedBoolean or allowedCodeableConcept is required.'
                    );
                }

                if ($hasAllowedBoolean && $hasAllowedConcept) {
                    $validator->errors()->add(
                        'substitution.allowedBoolean',
                        'Only one substitution allowed choice element may be provided.'
                    );
                }
            }
        });

        return $validator->validate();
    }
}
