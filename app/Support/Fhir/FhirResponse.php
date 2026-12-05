<?php

namespace App\Support\Fhir;

use Illuminate\Http\JsonResponse;

class FhirResponse
{
    public const CONTENT_TYPE = 'application/fhir+json';

    public static function resource(
        array $resource,
        int $status = 200,
        array $headers = []
    ): JsonResponse {
        return response()->json(
            $resource,
            $status,
            array_merge([
                'Content-Type' => self::CONTENT_TYPE,
            ], $headers)
        );
    }

    public static function operationOutcome(
        string $severity,
        string $code,
        string $diagnostics,
        int $status = 400,
        ?string $expression = null
    ): JsonResponse {
        $issue = [
            'severity' => $severity,
            'code' => $code,
            'diagnostics' => $diagnostics,
        ];

        if ($expression !== null) {
            $issue['expression'] = [$expression];
        }

        return self::resource([
            'resourceType' => 'OperationOutcome',
            'issue' => [$issue],
        ], $status);
    }

    public static function validationErrors(
        array $errors,
        int $status = 422
    ): JsonResponse {
        $issues = [];

        foreach ($errors as $field => $messages) {
            foreach ((array) $messages as $message) {
                $issues[] = [
                    'severity' => 'error',
                    'code' => 'invalid',
                    'diagnostics' => $message,
                    'expression' => [$field],
                ];
            }
        }

        return self::resource([
            'resourceType' => 'OperationOutcome',
            'issue' => $issues,
        ], $status);
    }

    public static function notFound(
        string $message = 'The requested resource was not found.'
    ): JsonResponse {
        return self::operationOutcome(
            'error',
            'not-found',
            $message,
            404
        );
    }

    public static function unauthorized(): JsonResponse
    {
        return self::operationOutcome(
            'error',
            'login',
            'Authentication is required to access this resource.',
            401
        );
    }

    public static function forbidden(): JsonResponse
    {
        return self::operationOutcome(
            'error',
            'forbidden',
            'You are not authorized to perform this operation.',
            403
        );
    }

    public static function serverError(): JsonResponse
    {
        return self::operationOutcome(
            'fatal',
            'exception',
            'An unexpected server error occurred.',
            500
        );
    }
}
