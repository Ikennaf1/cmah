<?php

namespace App\Services\Fhir\R4;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PatientValidator
{
    public function validate(array $data): array
    {
        if (($data['resourceType'] ?? null) !== 'Patient') {
            throw ValidationException::withMessages([
                'resourceType' => ['Expected FHIR resourceType Patient.'],
            ]);
        }

        $rules = [
            'resourceType' => ['required', 'in:Patient'],

            'id' => ['sometimes', 'string', 'max:64'],
            'meta' => ['sometimes', 'array'],
            'implicitRules' => ['sometimes', 'url'],
            'language' => ['sometimes', 'string', 'max:35'],
            'text' => ['sometimes', 'array'],
            'contained' => ['sometimes', 'array'],
            'extension' => ['sometimes', 'array'],
            'modifierExtension' => ['sometimes', 'array'],

            'identifier' => ['sometimes', 'array'],
            'identifier.*' => ['array'],
            'identifier.*.use' => [
                'sometimes',
                'in:usual,official,temp,secondary,old',
            ],
            'identifier.*.system' => ['sometimes', 'url'],
            'identifier.*.value' => ['sometimes', 'string'],
            'identifier.*.type' => ['sometimes', 'array'],

            'active' => ['sometimes', 'boolean'],

            'name' => ['sometimes', 'array'],
            'name.*' => ['array'],
            'name.*.use' => [
                'sometimes',
                'in:usual,official,temp,nickname,anonymous,old,maiden',
            ],
            'name.*.text' => ['sometimes', 'string'],
            'name.*.family' => ['sometimes', 'string'],
            'name.*.given' => ['sometimes', 'array'],
            'name.*.given.*' => ['string'],
            'name.*.prefix' => ['sometimes', 'array'],
            'name.*.suffix' => ['sometimes', 'array'],

            'telecom' => ['sometimes', 'array'],
            'telecom.*' => ['array'],
            'telecom.*.system' => [
                'sometimes',
                'in:phone,fax,email,pager,url,sms,other',
            ],
            'telecom.*.value' => ['sometimes', 'string'],
            'telecom.*.use' => [
                'sometimes',
                'in:home,work,temp,old,mobile',
            ],

            'gender' => [
                'sometimes',
                'in:male,female,other,unknown',
            ],

            'birthDate' => [
                'sometimes',
                'date_format:Y-m-d',
            ],

            'deceasedBoolean' => ['sometimes', 'boolean'],
            'deceasedDateTime' => ['sometimes', 'date'],

            'address' => ['sometimes', 'array'],
            'address.*' => ['array'],
            'address.*.use' => [
                'sometimes',
                'in:home,work,temp,old,billing',
            ],
            'address.*.type' => [
                'sometimes',
                'in:postal,physical,both',
            ],
            'address.*.text' => ['sometimes', 'string'],
            'address.*.line' => ['sometimes', 'array'],
            'address.*.city' => ['sometimes', 'string'],
            'address.*.district' => ['sometimes', 'string'],
            'address.*.state' => ['sometimes', 'string'],
            'address.*.postalCode' => ['sometimes', 'string'],
            'address.*.country' => ['sometimes', 'string'],

            'maritalStatus' => ['sometimes', 'array'],

            'multipleBirthBoolean' => ['sometimes', 'boolean'],
            'multipleBirthInteger' => ['sometimes', 'integer', 'min:1'],

            'photo' => ['sometimes', 'array'],
            'photo.*' => ['array'],

            'contact' => ['sometimes', 'array'],
            'contact.*' => ['array'],
            'contact.*.relationship' => ['sometimes', 'array'],
            'contact.*.name' => ['sometimes', 'array'],
            'contact.*.telecom' => ['sometimes', 'array'],
            'contact.*.address' => ['sometimes', 'array'],
            'contact.*.gender' => [
                'sometimes',
                'in:male,female,other,unknown',
            ],
            'contact.*.organization' => ['sometimes', 'array'],
            'contact.*.period' => ['sometimes', 'array'],

            'communication' => ['sometimes', 'array'],
            'communication.*' => ['array'],
            'communication.*.language' => ['required_with:communication.*', 'array'],
            'communication.*.preferred' => ['sometimes', 'boolean'],

            'generalPractitioner' => ['sometimes', 'array'],
            'generalPractitioner.*' => ['array'],

            'managingOrganization' => ['sometimes', 'array'],

            'link' => ['sometimes', 'array'],
            'link.*' => ['array'],
            'link.*.other' => ['required_with:link.*', 'array'],
            'link.*.type' => [
                'required_with:link.*',
                'in:replaced-by,replaces,refer,seealso',
            ],
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // FHIR choice elements cannot have multiple alternatives.
        $choiceGroups = [
            ['deceasedBoolean', 'deceasedDateTime'],
            ['multipleBirthBoolean', 'multipleBirthInteger'],
        ];

        foreach ($choiceGroups as $group) {
            $present = array_filter(
                $group,
                fn ($key) => array_key_exists($key, $data)
            );

            if (count($present) > 1) {
                throw ValidationException::withMessages([
                    $group[0] => [
                        'FHIR choice elements cannot be used together: '
                        . implode(', ', $present),
                    ],
                ]);
            }
        }

        if (
            isset($data['birthDate']) &&
            isset($data['deceasedDateTime']) &&
            strtotime($data['deceasedDateTime']) <
            strtotime($data['birthDate'])
        ) {
            throw ValidationException::withMessages([
                'deceasedDateTime' => [
                    'Death date cannot precede birth date.',
                ],
            ]);
        }

        return $data;
    }
}
