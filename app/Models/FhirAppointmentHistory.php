<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FhirAppointmentHistory extends Model
{
    protected $fillable = [
        'appointment_id',
        'fhir_id',
        'version_id',
        'resource',
        'action',
        'recorded_by',
    ];

    protected $casts = [
        'resource' => 'array',
        'version_id' => 'integer',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(
            FhirAppointment::class,
            'appointment_id'
        )->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
