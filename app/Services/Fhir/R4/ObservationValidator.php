<?php

namespace App\Services\Fhir\R4;

use DateTimeImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ObservationValidator
{
    /**
     * Validate a FHIR R4 Observation resource.
     */
    public function validate(array $resource): array
    {
        $validator = Validator::make($resource, $this->rules(), $this->messages());

        $validator->after(function ($validator) use ($resource) {

            // Resource type
            if (
                isset($resource['resourceType']) &&
                $resource['resourceType'] !== 'Observation'
            ) {
                $validator->errors()->add(
                    'resourceType',
                    'The resourceType must be Observation.'
                );
            }

            // Validate value[x] choice elements.
            $this->validateChoice(
                $validator,
                $resource,
                [
                    'valueQuantity',
                    'valueCodeableConcept',
                    'valueString',
                    'valueBoolean',
                    'valueInteger',
                    'valueRange',
                    'valueRatio',
                    'valueSampledData',
                    'valueTime',
                    'valueDateTime',
                    'valuePeriod',
                ],
                'value'
            );

            // An Observation cannot have both value[x] and dataAbsentReason.
            if (
                $this->hasAnyChoice($resource, [
                    'valueQuantity',
                    'valueCodeableConcept',
                    'valueString',
                    'valueBoolean',
                    'valueInteger',
                    'valueRange',
                    'valueRatio',
                    'valueSampledData',
                    'valueTime',
                    'valueDateTime',
                    'valuePeriod',
                ]) &&
                !empty($resource['dataAbsentReason'])
            ) {
                $validator->errors()->add(
                    'dataAbsentReason',
                    'dataAbsentReason cannot be used together with value[x].'
                );
            }

            // Validate effective[x] choice elements.
            $this->validateChoice(
                $validator,
                $resource,
                [
                    'effectiveDateTime',
                    'effectivePeriod',
                    'effectiveTiming',
                    'effectiveInstant',
                ],
                'effective'
            );

            // Validate each component.
            if (isset($resource['component']) && is_array($resource['component'])) {
                foreach ($resource['component'] as $index => $component) {

                    if (!is_array($component)) {
                        continue;
                    }

                    $prefix = "component.$index";

                    if (empty($component['code'])) {
                        $validator->errors()->add(
                            "$prefix.code",
                            'Each Observation component must have a code.'
                        );
                    }

                    $this->validateChoice(
                        $validator,
                        $component,
                        [
                            'valueQuantity',
                            'valueCodeableConcept',
                            'valueString',
                            'valueBoolean',
                            'valueInteger',
                            'valueRange',
                            'valueRatio',
                            'valueSampledData',
                            'valueTime',
                            'valueDateTime',
                            'valuePeriod',
                        ],
                        "$prefix.value"
                    );

                    if (
                        $this->hasAnyChoice($component, [
                            'valueQuantity',
                            'valueCodeableConcept',
                            'valueString',
                            'valueBoolean',
                            'valueInteger',
                            'valueRange',
                            'valueRatio',
                            'valueSampledData',
                            'valueTime',
                            'valueDateTime',
                            'valuePeriod',
                        ]) &&
                        !empty($component['dataAbsentReason'])
                    ) {
                        $validator->errors()->add(
                            "$prefix.dataAbsentReason",
                            'dataAbsentReason cannot be used together with value[x].'
                        );
                    }
                }
            }

            // Validate FHIR dateTime values.
            $dateTimeFields = [
                'effectiveDateTime',
                'effectivePeriod.start',
                'effectivePeriod.end',
                'issued',
            ];

            foreach ($dateTimeFields as $field) {
                $value = data_get($resource, $field);

                if ($value !== null && !$this->isValidFhirDateTime($value)) {
                    $validator->errors()->add(
                        $field,
                        "The $field field must be a valid FHIR dateTime."
                    );
                }
            }

            // effectiveInstant and issued must include a timezone.
            foreach (['effectiveInstant', 'issued'] as $field) {
                $value = data_get($resource, $field);

                if (
                    $value !== null &&
                    !$this->isValidFhirInstant($value)
                ) {
                    $validator->errors()->add(
                        $field,
                        "The $field field must be a valid FHIR instant."
                    );
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Return the original resource to preserve unrecognized FHIR fields.
        return $resource;
    }

    /**
     * Laravel validation rules.
     */
    protected function rules(): array
    {
        return [

            // Resource identity
            'resourceType' => ['required', 'string', 'in:Observation'],
            'id' => ['sometimes', 'nullable', 'string', 'max:64'],

            // Metadata
            'meta' => ['sometimes', 'array'],
            'meta.versionId' => ['sometimes', 'nullable', 'string'],
            'meta.lastUpdated' => ['sometimes', 'nullable', 'date'],
            'meta.source' => ['sometimes', 'nullable', 'string'],
            'meta.profile' => ['sometimes', 'array'],
            'meta.profile.*' => ['string'],
            'meta.security' => ['sometimes', 'array'],
            'meta.tag' => ['sometimes', 'array'],

            'implicitRules' => ['sometimes', 'nullable', 'string'],
            'language' => ['sometimes', 'nullable', 'string'],

            // Narrative and extensions
            'text' => ['sometimes', 'array'],
            'contained' => ['sometimes', 'array'],
            'extension' => ['sometimes', 'array'],
            'modifierExtension' => ['sometimes', 'array'],

            // Identifiers
            'identifier' => ['sometimes', 'array'],
            'identifier.*' => ['array'],
            'identifier.*.system' => ['sometimes', 'nullable', 'string'],
            'identifier.*.value' => ['sometimes', 'nullable', 'string'],
            'identifier.*.use' => [
                'sometimes',
                'nullable',
                'in:usual,official,temp,secondary,old'
            ],

            // Status
            'status' => [
                'required',
                'string',
                'in:registered,preliminary,final,amended,corrected,cancelled,entered-in-error,unknown'
            ],

            // Category
            'category' => ['sometimes', 'array'],
            'category.*' => ['array'],
            'category.*.coding' => ['sometimes', 'array'],
            'category.*.coding.*' => ['array'],
            'category.*.coding.*.system' => ['sometimes', 'nullable', 'string'],
            'category.*.coding.*.code' => ['sometimes', 'nullable', 'string'],
            'category.*.coding.*.display' => ['sometimes', 'nullable', 'string'],
            'category.*.text' => ['sometimes', 'nullable', 'string'],

            // Observation code
            'code' => ['required', 'array'],
            'code.coding' => ['sometimes', 'array'],
            'code.coding.*' => ['array'],
            'code.coding.*.system' => ['sometimes', 'nullable', 'string'],
            'code.coding.*.code' => ['sometimes', 'nullable', 'string'],
            'code.coding.*.display' => ['sometimes', 'nullable', 'string'],
            'code.text' => ['sometimes', 'nullable', 'string'],

            // Subject and encounter
            'subject' => ['sometimes', 'array'],
            'subject.reference' => ['sometimes', 'nullable', 'string'],
            'subject.type' => ['sometimes', 'nullable', 'string'],
            'subject.identifier' => ['sometimes', 'array'],
            'subject.display' => ['sometimes', 'nullable', 'string'],

            'focus' => ['sometimes', 'array'],
            'focus.*' => ['array'],
            'focus.*.reference' => ['sometimes', 'nullable', 'string'],

            'encounter' => ['sometimes', 'array'],
            'encounter.reference' => ['sometimes', 'nullable', 'string'],

            // Effective time
            'effectiveDateTime' => ['sometimes', 'nullable', 'string'],
            'effectiveInstant' => ['sometimes', 'nullable', 'string'],
            'effectivePeriod' => ['sometimes', 'array'],
            'effectivePeriod.start' => ['sometimes', 'nullable', 'string'],
            'effectivePeriod.end' => ['sometimes', 'nullable', 'string'],
            'effectiveTiming' => ['sometimes', 'array'],

            // Issued
            'issued' => ['sometimes', 'nullable', 'string'],

            // Performers
            'performer' => ['sometimes', 'array'],
            'performer.*' => ['array'],
            'performer.*.reference' => ['sometimes', 'nullable', 'string'],
            'performer.*.display' => ['sometimes', 'nullable', 'string'],

            // Value choices
            'valueQuantity' => ['sometimes', 'array'],
            'valueQuantity.value' => ['sometimes', 'nullable', 'numeric'],
            'valueQuantity.comparator' => [
                'sometimes',
                'nullable',
                'in:<,<=,>=,>'
            ],
            'valueQuantity.unit' => ['sometimes', 'nullable', 'string'],
            'valueQuantity.system' => ['sometimes', 'nullable', 'string'],
            'valueQuantity.code' => ['sometimes', 'nullable', 'string'],

            'valueCodeableConcept' => ['sometimes', 'array'],
            'valueString' => ['sometimes', 'nullable', 'string'],
            'valueBoolean' => ['sometimes', 'boolean'],
            'valueInteger' => ['sometimes', 'integer'],

            'valueRange' => ['sometimes', 'array'],
            'valueRange.low' => ['sometimes', 'array'],
            'valueRange.high' => ['sometimes', 'array'],

            'valueRatio' => ['sometimes', 'array'],
            'valueSampledData' => ['sometimes', 'array'],
            'valueTime' => ['sometimes', 'nullable', 'string'],
            'valueDateTime' => ['sometimes', 'nullable', 'string'],
            'valuePeriod' => ['sometimes', 'array'],

            // Data absent reason
            'dataAbsentReason' => ['sometimes', 'array'],

            // Interpretation
            'interpretation' => ['sometimes', 'array'],
            'interpretation.*' => ['array'],

            // Notes
            'note' => ['sometimes', 'array'],
            'note.*' => ['array'],
            'note.*.text' => ['required_with:note.*', 'string'],

            // Body site and method
            'bodySite' => ['sometimes', 'array'],
            'method' => ['sometimes', 'array'],

            // Specimen and device
            'specimen' => ['sometimes', 'array'],
            'specimen.reference' => ['sometimes', 'nullable', 'string'],

            'device' => ['sometimes', 'array'],
            'device.reference' => ['sometimes', 'nullable', 'string'],

            // Reference ranges
            'referenceRange' => ['sometimes', 'array'],
            'referenceRange.*' => ['array'],
            'referenceRange.*.low' => ['sometimes', 'array'],
            'referenceRange.*.high' => ['sometimes', 'array'],
            'referenceRange.*.type' => ['sometimes', 'array'],
            'referenceRange.*.appliesTo' => ['sometimes', 'array'],
            'referenceRange.*.age' => ['sometimes', 'array'],
            'referenceRange.*.text' => ['sometimes', 'nullable', 'string'],

            // Related observations
            'hasMember' => ['sometimes', 'array'],
            'hasMember.*.reference' => ['sometimes', 'nullable', 'string'],

            'derivedFrom' => ['sometimes', 'array'],
            'derivedFrom.*.reference' => ['sometimes', 'nullable', 'string'],

            // Components
            'component' => ['sometimes', 'array'],
            'component.*' => ['array'],
            'component.*.code' => ['required', 'array'],
            'component.*.valueQuantity' => ['sometimes', 'array'],
            'component.*.valueQuantity.value' => ['sometimes', 'nullable', 'numeric'],
            'component.*.valueCodeableConcept' => ['sometimes', 'array'],
            'component.*.valueString' => ['sometimes', 'nullable', 'string'],
            'component.*.valueBoolean' => ['sometimes', 'boolean'],
            'component.*.valueInteger' => ['sometimes', 'integer'],
            'component.*.valueRange' => ['sometimes', 'array'],
            'component.*.valueRatio' => ['sometimes', 'array'],
            'component.*.valueSampledData' => ['sometimes', 'array'],
            'component.*.valueTime' => ['sometimes', 'nullable', 'string'],
            'component.*.valueDateTime' => ['sometimes', 'nullable', 'string'],
            'component.*.valuePeriod' => ['sometimes', 'array'],
            'component.*.dataAbsentReason' => ['sometimes', 'array'],
            'component.*.interpretation' => ['sometimes', 'array'],
            'component.*.referenceRange' => ['sometimes', 'array'],
        ];
    }

    /**
     * Validate that only one choice element is supplied.
     */
    protected function validateChoice(
        $validator,
        array $resource,
        array $choices,
        string $field
    ): void {
        $present = $this->presentChoices($resource, $choices);

        if (count($present) > 1) {
            $validator->errors()->add(
                $field,
                'Only one FHIR choice element may be supplied: ' .
                implode(', ', $present)
            );
        }
    }

    /**
     * Determine which choice elements are present.
     */
    protected function presentChoices(array $resource, array $choices): array
    {
        return array_values(array_filter(
            $choices,
            fn ($choice) => array_key_exists($choice, $resource)
                && $resource[$choice] !== null
        ));
    }

    protected function hasAnyChoice(array $resource, array $choices): bool
    {
        return count($this->presentChoices($resource, $choices)) > 0;
    }

    /**
     * Validate FHIR dateTime.
     *
     * Supports year, year-month, date, and full dateTime.
     * A time component must include a timezone.
     */
    protected function isValidFhirDateTime(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $datePattern = '/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/';

        if (preg_match($datePattern, $value, $matches)) {
            $year = (int) $matches[1];

            if ($year < 1) {
                return false;
            }

            if (isset($matches[2]) && $matches[2] !== '') {
                $month = (int) $matches[2];

                if ($month < 1 || $month > 12) {
                    return false;
                }
            }

            if (isset($matches[3]) && $matches[3] !== '') {
                return checkdate(
                    (int) $matches[2],
                    (int) $matches[3],
                    $year
                );
            }

            return true;
        }

        if (!$this->isValidFhirInstant($value)) {
            return false;
        }

        return true;
    }

    /**
     * Validate FHIR instant.
     *
     * An instant requires a full timestamp and timezone.
     */
    protected function isValidFhirInstant(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/';

        if (!preg_match($pattern, $value)) {
            return false;
        }

        try {
            $date = new DateTimeImmutable($value);

            return $date !== false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Custom validation messages.
     */
    protected function messages(): array
    {
        return [
            'resourceType.required' => 'The resourceType field is required.',
            'resourceType.in' => 'The resourceType must be Observation.',

            'status.required' => 'Observation status is required.',
            'status.in' => 'The supplied Observation status is invalid.',

            'code.required' => 'Observation code is required.',
            'code.array' => 'Observation code must be a CodeableConcept object.',

            'component.*.code.required' => 'Every Observation component requires a code.',

            'valueQuantity.value.numeric' => 'The quantity value must be numeric.',
            'valueInteger.integer' => 'The integer value must be an integer.',
            'valueBoolean.boolean' => 'The Boolean value must be true or false.',
        ];
    }
}
