<?php

namespace App\Services\Fhir\R4;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EncounterValidator
{
    public function validate(array $resource): array
    {
        $validator = Validator::make($resource, [
            'resourceType' => [
                'required',
                'string',
                Rule::in(['Encounter']),
            ],

            'status' => [
                'required',
                'string',
                Rule::in([
                    'planned',
                    'arrived',
                    'triaged',
                    'in-progress',
                    'onleave',
                    'finished',
                    'cancelled',
                    'entered-in-error',
                    'unknown',
                ]),
            ],

            // FHIR R4 Encounter.class is a Coding.
            'class' => [
                'required',
                'array',
            ],

            'class.system' => [
                'nullable',
                'string',
                'max:255',
            ],

            'class.code' => [
                'nullable',
                'string',
                'max:255',
            ],

            'class.display' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Our application requires a Patient subject.
            'subject' => [
                'required',
                'array',
            ],

            'subject.reference' => [
                'required',
                'string',
                'max:255',
            ],

            'subject.display' => [
                'nullable',
                'string',
                'max:255',
            ],

            'period' => [
                'nullable',
                'array',
            ],

            'period.start' => [
                'nullable',
                'date',
            ],

            'period.end' => [
                'nullable',
                'date',
                'after_or_equal:period.start',
            ],

            'participant' => [
                'nullable',
                'array',
            ],

            'participant.*.individual.reference' => [
                'nullable',
                'string',
                'max:255',
            ],

            'participant.*.type' => [
                'nullable',
                'array',
            ],

            'reasonCode' => [
                'nullable',
                'array',
            ],

            'serviceProvider.reference' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $validator->validate();

        return $resource;
    }
}
