<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FhirEncounterHistory extends Model
{
    protected $fillable = [
        'encounter_id',
        'fhir_id',
        'version_id',
        'resource',
        'action',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'resource' => 'array',
            'version_id' => 'integer',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(
            FhirEncounter::class,
            'encounter_id'
        );
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
