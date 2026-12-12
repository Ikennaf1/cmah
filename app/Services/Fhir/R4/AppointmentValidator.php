<?php

namespace App\Services\Fhir\R4;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AppointmentValidator
{
    /**
     * Valid FHIR R4 Appointment statuses.
     */
    private const APPOINTMENT_STATUSES = [
        'proposed',
        'pending',
        'booked',
        'arrived',
        'fulfilled',
        'cancelled',
        'noshow',
        'entered-in-error',
        'checked-in',
        'waitlist',
    ];

    /**
     * Valid FHIR R4 participant statuses.
     */
    private const PARTICIPANT_STATUSES = [
        'accepted',
        'declined',
        'tentative',
        'needs-action',
    ];

    /**
     * Valid FHIR R4 participant required values.
     */
    private const PARTICIPANT_REQUIRED = [
        'required',
        'optional',
        'information-only',
    ];

    /**
     * Validate an Appointment resource.
     *
     * Returns the original resource to preserve fields and extensions
     * that are not explicitly validated here.
     *
     * @throws ValidationException
     */
    public function validate(array $resource): array
    {
        $validator = Validator::make($resource, $this->rules());

        $validator->after(function ($validator) use ($resource) {
            $this->validateParticipants($resource, $validator);
            $this->validateDateTimes($resource, $validator);
            $this->validateAppointmentInvariants($resource, $validator);
        });

        $validator->validate();

        return $resource;
    }

    /**
     * Base validation rules.
     */
    private function rules(): array
    {
        return [
            'resourceType' => [
                'required',
                'string',
                'in:Appointment',
            ],

            'identifier' => [
                'sometimes',
                'array',
            ],

            'status' => [
                'required',
                'string',
                'in:' . implode(',', self::APPOINTMENT_STATUSES),
            ],

            'cancelationReason' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'serviceCategory' => [
                'sometimes',
                'array',
            ],

            'serviceType' => [
                'sometimes',
                'array',
            ],

            'specialty' => [
                'sometimes',
                'array',
            ],

            'appointmentType' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'reasonCode' => [
                'sometimes',
                'array',
            ],

            'reasonReference' => [
                'sometimes',
                'array',
            ],

            'priority' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'start' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'end' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'minutesDuration' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'created' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'comment' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'patientInstruction' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'participant' => [
                'required',
                'array',
                'min:2',
            ],

            'participant.*' => [
                'required',
                'array',
            ],

            'participant.*.type' => [
                'sometimes',
                'array',
            ],

            'participant.*.actor' => [
                'required',
                'array',
            ],

            'participant.*.actor.reference' => [
                'required',
                'string',
            ],

            'participant.*.required' => [
                'sometimes',
                'nullable',
                'string',
                'in:' . implode(',', self::PARTICIPANT_REQUIRED),
            ],

            'participant.*.status' => [
                'required',
                'string',
                'in:' . implode(',', self::PARTICIPANT_STATUSES),
            ],

            'requestedPeriod' => [
                'sometimes',
                'array',
            ],
        ];
    }

    /**
     * Enforce exactly one Patient and one Practitioner participant.
     */
    private function validateParticipants(array $resource, $validator): void
    {
        $participants = $resource['participant'] ?? [];

        if (!is_array($participants)) {
            return;
        }

        $patientReferences = [];
        $practitionerReferences = [];

        foreach ($participants as $index => $participant) {
            if (!is_array($participant)) {
                continue;
            }

            $reference = data_get($participant, 'actor.reference');

            if (!is_string($reference) || $reference === '') {
                continue;
            }

            if (preg_match('~(?:^|/)Patient/([^/]+)$~', $reference, $matches)) {
                $patientReferences[] = $matches[1];
                continue;
            }

            if (preg_match('~(?:^|/)Practitioner/([^/]+)$~', $reference, $matches)) {
                $practitionerReferences[] = $matches[1];
                continue;
            }

            $validator->errors()->add(
                "participant.{$index}.actor.reference",
                'The participant must reference a Patient or Practitioner.'
            );
        }

        if (count($participants) !== 2) {
            $validator->errors()->add(
                'participant',
                'An Appointment must contain exactly two participants: one Patient and one Practitioner.'
            );
        }

        if (count($patientReferences) !== 1) {
            $validator->errors()->add(
                'participant',
                'An Appointment must contain exactly one Patient participant.'
            );
        }

        if (count($practitionerReferences) !== 1) {
            $validator->errors()->add(
                'participant',
                'An Appointment must contain exactly one Practitioner participant.'
            );
        }
    }

    /**
     * Validate FHIR instant values for start and end.
     */
    private function validateDateTimes(array $resource, $validator): void
    {
        foreach (['start', 'end'] as $field) {
            if (!isset($resource[$field])) {
                continue;
            }

            if (!$this->isValidInstant($resource[$field])) {
                $validator->errors()->add(
                    $field,
                    "The {$field} field must be a valid FHIR instant with a timezone."
                );
            }
        }

        if (
            isset($resource['start'], $resource['end'])
            && $this->isValidInstant($resource['start'])
            && $this->isValidInstant($resource['end'])
        ) {
            try {
                $start = new DateTimeImmutable($resource['start']);
                $end = new DateTimeImmutable($resource['end']);

                if ($end <= $start) {
                    $validator->errors()->add(
                        'end',
                        'The Appointment end must be later than its start.'
                    );
                }
            } catch (\Throwable $e) {
                // The individual instant validation reports invalid values.
            }
        }
    }

    /**
     * Check FHIR Appointment invariants.
     */
    private function validateAppointmentInvariants(
        array $resource,
        $validator
    ): void {
        $status = $resource['status'] ?? null;

        $hasStart = isset($resource['start']) && $resource['start'] !== '';
        $hasEnd = isset($resource['end']) && $resource['end'] !== '';

        // app-2: Either start and end are specified, or neither.
        if ($hasStart !== $hasEnd) {
            $validator->errors()->add(
                'start',
                'Appointment start and end must either both be supplied or both be omitted.'
            );
        }

        // app-3: Missing start/end is only permitted for these statuses.
        if (
            (!$hasStart || !$hasEnd)
            && !in_array($status, ['proposed', 'cancelled'], true)
        ) {
            $validator->errors()->add(
                'start',
                'Only proposed, cancelled, or waitlist Appointments may omit start and end.'
            );
        }

        // app-4: Cancellation reason is only permitted for cancelled or noshow.
        if (
            !empty($resource['cancelationReason'])
            && !in_array($status, ['cancelled', 'noshow'], true)
        ) {
            $validator->errors()->add(
                'cancelationReason',
                'A cancellation reason may only be supplied for cancelled or noshow Appointments.'
            );
        }
    }

    /**
     * Validate an ISO 8601 FHIR instant.
     *
     * FHIR instant requires a timezone and seconds.
     */
    private function isValidInstant($value): bool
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

            return $date->format('Y-m-d\TH:i:s') !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
