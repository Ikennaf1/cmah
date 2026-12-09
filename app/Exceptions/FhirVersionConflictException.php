<?php

namespace App\Exceptions;

use RuntimeException;

class FhirVersionConflictException extends RuntimeException
{
    public function __construct(
        public readonly int $expectedVersion,
        public readonly int $currentVersion
    ) {
        parent::__construct(
            "Version conflict. Expected version {$expectedVersion}, " .
            "but the current version is {$currentVersion}."
        );
    }
}
