<?php

namespace App\Services\Fhir\R4;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use DateTimeImmutable;

class ConditionValidator
{
    /**
     * Validate a FHIR R4 Condition resource.
     *
     * Returns the original resource to preserve all
     * supported and unsupported FHIR fields and extensions.
     */
    public function validate(array $resource): array
    {
        $validator = Validator::make($resource, $this->rules());

        $validator->after(function ($validator) use ($resource) {
            $this->validateChoiceElements($resource, $validator);
            $this->validateConditionInvariants($resource, $validator);
        });

        $validator->validate();

        return $resource;
    }

    protected function rules(): array
    {
        $dateTime = function ($attribute, $value, $fail) {
            if (!$this->isValidFhirDateTime($value)) {
                $fail("The {$attribute} must be a valid FHIR dateTime.");
            }
        };

        return [

            // Resource identification
            'resourceType' => [
                'required',
                'in:Condition',
            ],

            // Identifiers
            'identifier' => ['sometimes', 'array'],
            'identifier.*' => ['array'],
            'identifier.*.use' => [
                'sometimes',
                'in:usual,official,temp,secondary,old',
            ],
            'identifier.*.system' => ['sometimes', 'string', 'max:255'],
            'identifier.*.value' => ['sometimes', 'string', 'max:255'],

            // Clinical status
            'clinicalStatus' => ['sometimes', 'array'],
            'clinicalStatus.coding' => ['sometimes', 'array'],
            'clinicalStatus.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'clinicalStatus.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'clinicalStatus.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'clinicalStatus.text' => ['sometimes', 'string'],

            // Verification status
            'verificationStatus' => ['sometimes', 'array'],
            'verificationStatus.coding' => ['sometimes', 'array'],
            'verificationStatus.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'verificationStatus.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'verificationStatus.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'verificationStatus.text' => ['sometimes', 'string'],

            // Category
            'category' => ['sometimes', 'array'],
            'category.*' => ['array'],
            'category.*.coding' => ['sometimes', 'array'],
            'category.*.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'category.*.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'category.*.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'category.*.text' => ['sometimes', 'string'],

            // Severity
            'severity' => ['sometimes', 'array'],
            'severity.coding' => ['sometimes', 'array'],
            'severity.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'severity.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'severity.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'severity.text' => ['sometimes', 'string'],

            // Condition code
            'code' => ['sometimes', 'array'],
            'code.coding' => ['sometimes', 'array'],
            'code.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'code.coding.*.version' => ['sometimes', 'string', 'max:255'],
            'code.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'code.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'code.coding.*.userSelected' => ['sometimes', 'boolean'],
            'code.text' => ['sometimes', 'string'],

            // Body site
            'bodySite' => ['sometimes', 'array'],
            'bodySite.*' => ['array'],
            'bodySite.*.coding' => ['sometimes', 'array'],
            'bodySite.*.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'bodySite.*.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'bodySite.*.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'bodySite.*.text' => ['sometimes', 'string'],

            // Patient / Group subject
            'subject' => ['required', 'array'],
            'subject.reference' => ['required', 'string', 'max:500'],
            'subject.type' => ['sometimes', 'string', 'max:255'],
            'subject.display' => ['sometimes', 'string', 'max:255'],
            'subject.identifier' => ['sometimes', 'array'],

            // Related Encounter
            'encounter' => ['sometimes', 'array'],
            'encounter.reference' => ['sometimes', 'string', 'max:500'],
            'encounter.type' => ['sometimes', 'string', 'max:255'],
            'encounter.display' => ['sometimes', 'string', 'max:255'],

            // Onset choice elements
            'onsetDateTime' => ['sometimes', $dateTime],
            'onsetString' => ['sometimes', 'string'],
            'onsetAge' => ['sometimes', 'array'],
            'onsetAge.value' => ['sometimes', 'numeric'],
            'onsetAge.comparator' => ['sometimes', 'in:<,<=,>=,>'],
            'onsetAge.unit' => ['sometimes', 'string', 'max:100'],
            'onsetAge.system' => ['sometimes', 'string', 'max:255'],
            'onsetAge.code' => ['sometimes', 'string', 'max:100'],

            'onsetPeriod' => ['sometimes', 'array'],
            'onsetPeriod.start' => ['sometimes', $dateTime],
            'onsetPeriod.end' => ['sometimes', $dateTime],

            'onsetRange' => ['sometimes', 'array'],
            'onsetRange.low' => ['sometimes', 'array'],
            'onsetRange.low.value' => ['sometimes', 'numeric'],
            'onsetRange.high' => ['sometimes', 'array'],
            'onsetRange.high.value' => ['sometimes', 'numeric'],

            // Abatement choice elements
            'abatementDateTime' => ['sometimes', $dateTime],
            'abatementString' => ['sometimes', 'string'],
            'abatementAge' => ['sometimes', 'array'],
            'abatementAge.value' => ['sometimes', 'numeric'],
            'abatementAge.comparator' => ['sometimes', 'in:<,<=,>=,>'],
            'abatementAge.unit' => ['sometimes', 'string', 'max:100'],
            'abatementAge.system' => ['sometimes', 'string', 'max:255'],
            'abatementAge.code' => ['sometimes', 'string', 'max:100'],

            'abatementPeriod' => ['sometimes', 'array'],
            'abatementPeriod.start' => ['sometimes', $dateTime],
            'abatementPeriod.end' => ['sometimes', $dateTime],

            'abatementRange' => ['sometimes', 'array'],
            'abatementRange.low' => ['sometimes', 'array'],
            'abatementRange.low.value' => ['sometimes', 'numeric'],
            'abatementRange.high' => ['sometimes', 'array'],
            'abatementRange.high.value' => ['sometimes', 'numeric'],

            // Recorded date
            'recordedDate' => ['sometimes', $dateTime],

            // Recorder and asserter
            'recorder' => ['sometimes', 'array'],
            'recorder.reference' => ['sometimes', 'string', 'max:500'],
            'recorder.display' => ['sometimes', 'string', 'max:255'],

            'asserter' => ['sometimes', 'array'],
            'asserter.reference' => ['sometimes', 'string', 'max:500'],
            'asserter.display' => ['sometimes', 'string', 'max:255'],

            // Stage
            'stage' => ['sometimes', 'array'],
            'stage.*' => ['array'],
            'stage.*.summary' => ['sometimes', 'array'],
            'stage.*.summary.coding' => ['sometimes', 'array'],
            'stage.*.summary.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'stage.*.summary.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'stage.*.summary.coding.*.display' => ['sometimes', 'string', 'max:255'],
            'stage.*.summary.text' => ['sometimes', 'string'],
            'stage.*.assessment' => ['sometimes', 'array'],
            'stage.*.assessment.*.reference' => ['sometimes', 'string', 'max:500'],
            'stage.*.assessment.*.display' => ['sometimes', 'string', 'max:255'],
            'stage.*.type' => ['sometimes', 'array'],
            'stage.*.type.coding' => ['sometimes', 'array'],
            'stage.*.type.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'stage.*.type.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'stage.*.type.text' => ['sometimes', 'string'],

            // Evidence
            'evidence' => ['sometimes', 'array'],
            'evidence.*' => ['array'],
            'evidence.*.code' => ['sometimes', 'array'],
            'evidence.*.code.*.coding' => ['sometimes', 'array'],
            'evidence.*.code.*.coding.*.system' => ['sometimes', 'string', 'max:255'],
            'evidence.*.code.*.coding.*.code' => ['sometimes', 'string', 'max:255'],
            'evidence.*.code.*.text' => ['sometimes', 'string'],
            'evidence.*.detail' => ['sometimes', 'array'],
            'evidence.*.detail.*.reference' => ['sometimes', 'string', 'max:500'],
            'evidence.*.detail.*.display' => ['sometimes', 'string', 'max:255'],

            // Notes
            'note' => ['sometimes', 'array'],
            'note.*' => ['array'],
            'note.*.text' => ['required_with:note.*', 'string'],
            'note.*.authorString' => ['sometimes', 'string', 'max:255'],
            'note.*.time' => ['sometimes', $dateTime],
        ];
    }


    /**
     * Validate FHIR choice elements.
     *
     * Condition.onset[x] and Condition.abatement[x]
     * may each contain only one choice.
     */
    protected function validateChoiceElements(
        array $resource,
        $validator
    ): void {
        $onsetFields = [
            'onsetDateTime',
            'onsetAge',
            'onsetPeriod',
            'onsetRange',
            'onsetString',
        ];

        $abatementFields = [
            'abatementDateTime',
            'abatementAge',
            'abatementPeriod',
            'abatementRange',
            'abatementString',
        ];

        $this->validateSingleChoice(
            $resource,
            $onsetFields,
            'onset',
            $validator
        );

        $this->validateSingleChoice(
            $resource,
            $abatementFields,
            'abatement',
            $validator
        );
    }


    /**
     * Ensure only one choice element is supplied.
     */
    protected function validateSingleChoice(
        array $resource,
        array $fields,
        string $element,
        $validator
    ): void {
        $present = array_filter(
            $fields,
            fn ($field) => array_key_exists($field, $resource)
        );

        if (count($present) > 1) {
            $validator->errors()->add(
                $element,
                "Only one {$element}[x] choice element may be supplied."
            );
        }
    }


    /**
     * Validate Condition-specific FHIR invariants.
     */
    protected function validateConditionInvariants(
        array $resource,
        $validator
    ): void {
        $clinicalSystem =
            'http://terminology.hl7.org/CodeSystem/condition-clinical';

        $verificationSystem =
            'http://terminology.hl7.org/CodeSystem/condition-ver-status';

        $categorySystem =
            'http://terminology.hl7.org/CodeSystem/condition-category';

        $clinicalCodes = $this->codesForSystem(
            $resource['clinicalStatus'] ?? [],
            $clinicalSystem
        );

        $verificationCodes = $this->codesForSystem(
            $resource['verificationStatus'] ?? [],
            $verificationSystem
        );

        $categoryCodes = [];

        foreach ($resource['category'] ?? [] as $category) {
            $categoryCodes = array_merge(
                $categoryCodes,
                $this->codesForSystem($category, $categorySystem)
            );
        }

        // Validate standard clinical status codes when the
        // standard FHIR terminology system is explicitly used.
        $allowedClinicalCodes = [
            'active',
            'recurrence',
            'relapse',
            'inactive',
            'remission',
            'resolved',
        ];

        foreach ($clinicalCodes as $code) {
            if (!in_array($code, $allowedClinicalCodes, true)) {
                $validator->errors()->add(
                    'clinicalStatus',
                    "Invalid Condition clinical status code: {$code}."
                );
            }
        }

        // Validate standard verification status codes.
        $allowedVerificationCodes = [
            'unconfirmed',
            'provisional',
            'differential',
            'confirmed',
            'refuted',
            'entered-in-error',
        ];

        foreach ($verificationCodes as $code) {
            if (!in_array($code, $allowedVerificationCodes, true)) {
                $validator->errors()->add(
                    'verificationStatus',
                    "Invalid Condition verification status code: {$code}."
                );
            }
        }

        // Validate standard category codes.
        $allowedCategoryCodes = [
            'problem-list-item',
            'encounter-diagnosis',
        ];

        foreach ($categoryCodes as $code) {
            if (!in_array($code, $allowedCategoryCodes, true)) {
                $validator->errors()->add(
                    'category',
                    "Invalid standard Condition category code: {$code}."
                );
            }
        }

        // con-5:
        // clinicalStatus must not be present when verificationStatus
        // is entered-in-error.
        if (
            in_array('entered-in-error', $verificationCodes, true)
            && array_key_exists('clinicalStatus', $resource)
        ) {
            $validator->errors()->add(
                'clinicalStatus',
                'clinicalStatus must not be present when verificationStatus is entered-in-error.'
            );
        }

        $hasAbatement = collect([
            'abatementDateTime',
            'abatementAge',
            'abatementPeriod',
            'abatementRange',
            'abatementString',
        ])->contains(
            fn ($field) => array_key_exists($field, $resource)
        );

        // con-4:
        // If abated, clinicalStatus must be inactive, resolved or remission.
        if ($hasAbatement) {
            $allowedAbatedStatuses = [
                'inactive',
                'resolved',
                'remission',
            ];

            if (
                !array_intersect(
                    $clinicalCodes,
                    $allowedAbatedStatuses
                )
            ) {
                $validator->errors()->add(
                    'clinicalStatus',
                    'An abated Condition must have clinicalStatus inactive, resolved or remission.'
                );
            }
        }

        // con-1:
        // Each stage must contain a summary or an assessment.
        foreach ($resource['stage'] ?? [] as $index => $stage) {
            if (
                empty($stage['summary'])
                && empty($stage['assessment'])
            ) {
                $validator->errors()->add(
                    "stage.{$index}",
                    'A Condition stage must contain a summary or an assessment.'
                );
            }
        }

        // con-2:
        // Each evidence element must contain a code or details.
        foreach ($resource['evidence'] ?? [] as $index => $evidence) {
            if (
                empty($evidence['code'])
                && empty($evidence['detail'])
            ) {
                $validator->errors()->add(
                    "evidence.{$index}",
                    'Condition evidence must contain a code or supporting details.'
                );
            }
        }

        // con-3 is a FHIR best-practice guideline, not a hard
        // invariant. We deliberately do not reject a resource
        // solely because a problem-list item lacks clinicalStatus.
    }


    /**
     * Get codes belonging to a particular terminology system.
     */
    protected function codesForSystem(
        array $concept,
        string $system
    ): array {
        $codes = [];

        foreach ($concept['coding'] ?? [] as $coding) {
            if (($coding['system'] ?? null) === $system) {
                if (isset($coding['code'])) {
                    $codes[] = $coding['code'];
                }
            }
        }

        return $codes;
    }


    /**
     * Validate a FHIR dateTime.
     *
     * FHIR dateTime allows:
     * YYYY
     * YYYY-MM
     * YYYY-MM-DD
     * YYYY-MM-DDThh:mm:ss+zz:zz
     * YYYY-MM-DDThh:mm:ssZ
     *
     * A timezone is required when a time component is supplied.
     */
    protected function isValidFhirDateTime($value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        // Year only.
        if (preg_match('/^\d{4}$/', $value)) {
            return true;
        }

        // Year and month.
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $matches)) {
            return checkdate(
                (int) $matches[2],
                1,
                (int) $matches[1]
            );
        }

        // Full calendar date.
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return checkdate(
                (int) $matches[2],
                (int) $matches[3],
                (int) $matches[1]
            );
        }

        // Full date-time with mandatory timezone.
        $pattern = '/^\d{4}-\d{2}-\d{2}T'
            . '\d{2}:\d{2}:\d{2}'
            . '(?:\.\d+)?'
            . '(?:Z|[+-]\d{2}:\d{2})$/';

        if (!preg_match($pattern, $value)) {
            return false;
        }

        try {
            new DateTimeImmutable($value);

            return true;
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
