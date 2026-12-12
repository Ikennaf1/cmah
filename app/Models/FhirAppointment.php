<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FhirAppointment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'fhir_id',
        'patient_id',
        'practitioner_id',
        'resource',
        'version_id',
        'created_by',
        'start_at',
        'end_at',
        'schedule_status',
    ];

    protected $casts = [
        'resource' => 'array',
        'version_id' => 'integer',
        'start_at' => 'immutable_datetime',
        'end_at' => 'immutable_datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(FhirPatient::class, 'patient_id');
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(FhirPractitioner::class, 'practitioner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(
            FhirAppointmentHistory::class,
            'appointment_id'
        )->orderByDesc('version_id');
    }

    public function scopeByFhirId($query, string $fhirId)
    {
        return $query->where('fhir_id', $fhirId);
    }

    public function getFhirId(): string
    {
        return $this->fhir_id;
    }

    public function getFhirResource(): array
    {
        return $this->resource;
    }

    public function setFhirResource(array $resource): void
    {
        $this->resource = $resource;
    }

    public function incrementVersion(): int
    {
        $this->version_id++;

        return $this->version_id;
    }
}
