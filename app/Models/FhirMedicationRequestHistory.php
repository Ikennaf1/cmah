<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\FhirMedicationRequest;

class FhirMedicationRequestHistory extends Model
{
    protected $fillable = [
        'medication_request_id',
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

    public function medicationRequest(): BelongsTo
    {
        return $this->belongsTo(
            FhirMedicationRequest::class,
            'medication_request_id'
        )->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
