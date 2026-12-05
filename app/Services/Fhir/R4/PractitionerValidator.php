<?php

namespace App\Services\Fhir\R4;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PractitionerValidator
{
    /**
     * Validate a FHIR R4 Practitioner resource.
     *
     * @throws ValidationException
     */
    public function validate(array $resource): array
    {
        $validator = Validator::make($resource, $this->rules(), $this->messages());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * Validation rules.
     */
    private function rules(): array
    {
        return [

            // Resource identification
            'resourceType' => [
                'required',
                'string',
                'in:Practitioner',
            ],

            'id' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
            ],

            // Resource metadata
            'meta' => ['sometimes', 'array'],
            'meta.versionId' => ['sometimes', 'nullable', 'string'],
            'meta.lastUpdated' => ['sometimes', 'nullable', 'date'],
            'meta.profile' => ['sometimes', 'array'],
            'meta.profile.*' => ['string', 'url'],

            'implicitRules' => ['sometimes', 'nullable', 'url'],
            'language' => ['sometimes', 'nullable', 'string', 'max:10'],

            // Identifier
            'identifier' => ['sometimes', 'array'],
            'identifier.*' => ['required', 'array'],
            'identifier.*.use' => [
                'sometimes',
                'nullable',
                'in:usual,official,temp,secondary,old',
            ],
            'identifier.*.system' => ['sometimes', 'nullable', 'url'],
            'identifier.*.value' => ['sometimes', 'nullable', 'string', 'max:255'],
            'identifier.*.period' => ['sometimes', 'array'],
            'identifier.*.period.start' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'identifier.*.period.end' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'identifier.*.assigner' => ['sometimes', 'array'],
            'identifier.*.assigner.reference' => ['sometimes', 'nullable', 'string'],
            'identifier.*.assigner.display' => ['sometimes', 'nullable', 'string'],

            // Active
            'active' => ['sometimes', 'boolean'],

            // Names
            'name' => ['sometimes', 'array'],
            'name.*' => ['required', 'array'],
            'name.*.use' => [
                'sometimes',
                'nullable',
                'in:usual,official,temp,nickname,anonymous,old,maiden',
            ],
            'name.*.text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'name.*.family' => ['sometimes', 'nullable', 'string', 'max:255'],
            'name.*.given' => ['sometimes', 'array'],
            'name.*.given.*' => ['string', 'max:255'],
            'name.*.prefix' => ['sometimes', 'array'],
            'name.*.prefix.*' => ['string', 'max:50'],
            'name.*.suffix' => ['sometimes', 'array'],
            'name.*.suffix.*' => ['string', 'max:50'],
            'name.*.period' => ['sometimes', 'array'],
            'name.*.period.start' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'name.*.period.end' => ['sometimes', 'nullable', $this->fhirDateTime()],

            // Telecom
            'telecom' => ['sometimes', 'array'],
            'telecom.*' => ['required', 'array'],
            'telecom.*.system' => [
                'sometimes',
                'nullable',
                'in:phone,fax,email,pager,url,sms,other',
            ],
            'telecom.*.value' => ['sometimes', 'nullable', 'string', 'max:255'],
            'telecom.*.use' => [
                'sometimes',
                'nullable',
                'in:home,work,temp,old,mobile',
            ],
            'telecom.*.rank' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'telecom.*.period' => ['sometimes', 'array'],
            'telecom.*.period.start' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'telecom.*.period.end' => ['sometimes', 'nullable', $this->fhirDateTime()],

            // Addresses
            'address' => ['sometimes', 'array'],
            'address.*' => ['required', 'array'],
            'address.*.use' => [
                'sometimes',
                'nullable',
                'in:home,work,temp,old,billing',
            ],
            'address.*.type' => [
                'sometimes',
                'nullable',
                'in:postal,physical,both',
            ],
            'address.*.text' => ['sometimes', 'nullable', 'string'],
            'address.*.line' => ['sometimes', 'array'],
            'address.*.line.*' => ['string', 'max:255'],
            'address.*.city' => ['sometimes', 'nullable', 'string'],
            'address.*.district' => ['sometimes', 'nullable', 'string'],
            'address.*.state' => ['sometimes', 'nullable', 'string'],
            'address.*.postalCode' => ['sometimes', 'nullable', 'string'],
            'address.*.country' => ['sometimes', 'nullable', 'string'],
            'address.*.period' => ['sometimes', 'array'],
            'address.*.period.start' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'address.*.period.end' => ['sometimes', 'nullable', $this->fhirDateTime()],

            // Administrative gender
            'gender' => [
                'sometimes',
                'nullable',
                'in:male,female,other,unknown',
            ],

            // Date of birth
            'birthDate' => [
                'sometimes',
                'nullable',
                $this->fhirDate(),
            ],

            // Photos
            'photo' => ['sometimes', 'array'],
            'photo.*' => ['required', 'array'],
            'photo.*.contentType' => ['sometimes', 'nullable', 'string'],
            'photo.*.language' => ['sometimes', 'nullable', 'string'],
            'photo.*.data' => ['sometimes', 'nullable', 'string'],
            'photo.*.url' => ['sometimes', 'nullable', 'url'],
            'photo.*.size' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'photo.*.hash' => ['sometimes', 'nullable', 'string'],
            'photo.*.title' => ['sometimes', 'nullable', 'string'],
            'photo.*.creation' => ['sometimes', 'nullable', 'date'],

            // Qualifications
            'qualification' => ['sometimes', 'array'],
            'qualification.*' => ['required', 'array'],

            'qualification.*.identifier' => ['sometimes', 'array'],
            'qualification.*.identifier.*' => ['required', 'array'],
            'qualification.*.identifier.*.system' => ['sometimes', 'nullable', 'url'],
            'qualification.*.identifier.*.value' => ['sometimes', 'nullable', 'string'],
            'qualification.*.identifier.*.use' => [
                'sometimes',
                'nullable',
                'in:usual,official,temp,secondary,old',
            ],

            'qualification.*.code' => ['required', 'array'],
            'qualification.*.code.text' => ['sometimes', 'nullable', 'string'],

            'qualification.*.code.coding' => ['sometimes', 'array'],
            'qualification.*.code.coding.*' => ['required', 'array'],
            'qualification.*.code.coding.*.system' => ['sometimes', 'nullable', 'url'],
            'qualification.*.code.coding.*.version' => ['sometimes', 'nullable', 'string'],
            'qualification.*.code.coding.*.code' => ['sometimes', 'nullable', 'string'],
            'qualification.*.code.coding.*.display' => ['sometimes', 'nullable', 'string'],

            'qualification.*.period' => ['sometimes', 'array'],
            'qualification.*.period.start' => ['sometimes', 'nullable', $this->fhirDateTime()],
            'qualification.*.period.end' => ['sometimes', 'nullable', $this->fhirDateTime()],

            'qualification.*.issuer' => ['sometimes', 'array'],
            'qualification.*.issuer.reference' => ['sometimes', 'nullable', 'string'],
            'qualification.*.issuer.type' => ['sometimes', 'nullable', 'string'],
            'qualification.*.issuer.display' => ['sometimes', 'nullable', 'string'],

            // Communication languages
            'communication' => ['sometimes', 'array'],
            'communication.*' => ['required', 'array'],
            'communication.*.text' => ['sometimes', 'nullable', 'string'],
            'communication.*.coding' => ['sometimes', 'array'],
            'communication.*.coding.*' => ['required', 'array'],
            'communication.*.coding.*.system' => ['sometimes', 'nullable', 'url'],
            'communication.*.coding.*.code' => ['sometimes', 'nullable', 'string'],
            'communication.*.coding.*.display' => ['sometimes', 'nullable', 'string'],

            // FHIR extensions
            'extension' => ['sometimes', 'array'],
            'modifierExtension' => ['sometimes', 'array'],

        ];
    }

    /**
     * Custom FHIR date validator.
     *
     * FHIR date supports:
     * YYYY
     * YYYY-MM
     * YYYY-MM-DD
     */
    private function fhirDate(): Closure
    {
        return function ($attribute, $value, $fail) {
            if (!is_string($value)) {
                $fail("The {$attribute} must be a valid FHIR date.");
                return;
            }

            if (!preg_match('/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/', $value, $matches)) {
                $fail("The {$attribute} must use YYYY, YYYY-MM, or YYYY-MM-DD format.");
                return;
            }

            $year = (int) $matches[1];

            if ($year < 1) {
                $fail("The {$attribute} must have a valid year.");
                return;
            }

            if (isset($matches[2]) && $matches[2] !== '') {
                $month = (int) $matches[2];

                if ($month < 1 || $month > 12) {
                    $fail("The {$attribute} must have a valid month.");
                    return;
                }
            }

            if (isset($matches[3]) && $matches[3] !== '') {
                $day = (int) $matches[3];

                if (!checkdate($month, $day, $year)) {
                    $fail("The {$attribute} must be a valid calendar date.");
                }
            }
        };
    }

    /**
     * FHIR dateTime validator.
     */
    private function fhirDateTime(): Closure
    {
        return function ($attribute, $value, $fail) {
            if (!is_string($value)) {
                $fail("The {$attribute} must be a valid FHIR dateTime.");
                return;
            }

            // FHIR dateTime supports a date-only value or
            // a date and time with an optional timezone.
            $pattern = '/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?)?$/';

            if (!preg_match($pattern, $value)) {
                $fail("The {$attribute} must be a valid FHIR dateTime.");
                return;
            }

            $date = substr($value, 0, 10);

            if (!$this->isValidFullDate($date)) {
                $fail("The {$attribute} must contain a valid calendar date.");
                return;
            }

            if (str_contains($value, 'T')) {
                $time = substr($value, 11, 8);
                $parts = explode(':', $time);

                if (
                    count($parts) !== 3 ||
                    (int) $parts[0] > 23 ||
                    (int) $parts[1] > 59 ||
                    (float) $parts[2] >= 60
                ) {
                    $fail("The {$attribute} must contain a valid time.");
                }
            }
        };
    }

    /**
     * Validate a complete YYYY-MM-DD date.
     */
    private function isValidFullDate(string $date): bool
    {
        $parts = explode('-', $date);

        return count($parts) === 3
            && checkdate(
                (int) $parts[1],
                (int) $parts[2],
                (int) $parts[0]
            );
    }

    /**
     * Custom validation messages.
     */
    private function messages(): array
    {
        return [
            'resourceType.required' => 'The resourceType field is required.',
            'resourceType.in' => 'The resourceType must be Practitioner.',

            'gender.in' => 'Gender must be male, female, other, or unknown.',

            'active.boolean' => 'Active must be a boolean value.',

            'qualification.*.code.required' =>
                'Every qualification must have a code.',

            'qualification.*.code.array' =>
                'Qualification code must be an object.',

            'birthDate.*' => 'Birth date must be a valid FHIR date.',
        ];
    }
}
