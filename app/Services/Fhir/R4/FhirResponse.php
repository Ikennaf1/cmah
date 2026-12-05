<?php

namespace App\Services\Fhir\R4;

use Illuminate\Http\JsonResponse;

class FhirResponse
{
    public static function resource(
        array $resource,
        int $status = 200,
        array $headers = []
    ): JsonResponse {
        return response()->json(
            $resource,
            $status,
            array_merge([
                'Content-Type' => 'application/fhir+json',
            ], $headers)
        );
    }

    public static function outcome(
        string $severity,
        string $code,
        string $diagnostics,
        int $status = 400
    ): JsonResponse {
        return self::resource([
            'resourceType' => 'OperationOutcome',
            'issue' => [
                [
                    'severity' => $severity,
                    'code' => $code,
                    'diagnostics' => $diagnostics,
                ],
            ],
        ], $status);
    }

    public static function notFound(): JsonResponse
    {
        return self::outcome(
            'error',
            'not-found',
            'Patient resource not found.',
            404
        );
    }
}
