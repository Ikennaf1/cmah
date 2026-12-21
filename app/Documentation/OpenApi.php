<?php

namespace App\Documentation;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Healthcare API - FHIR R4',
    version: '1.0.0',
    description: 'Laravel FHIR R4 Healthcare API'
)]
#[OA\Server(
    url: '/api/v1',
    description: 'FHIR R4 API'
)]
#[OA\SecurityScheme(
    securityScheme: 'BearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum'
)]
class OpenApi
{
}
