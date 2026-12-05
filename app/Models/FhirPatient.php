<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FhirPatient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'fhir_id',
        'resource',
        'version_id',
    ];

    protected function casts(): array
    {
        return [
            'resource' => 'array',
            'version_id' => 'integer',
        ];
    }
}
