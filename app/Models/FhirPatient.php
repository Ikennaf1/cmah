<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\FhirPractitioner;
use App\Models\FhirEncounter;
use App\Models\FhirCondition;
use App\Models\FhirAppointment;

class FhirPatient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'fhir_id',
        'resource',
        'version_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'resource' => 'array',
            'version_id' => 'integer',
        ];
    }

    public function scopeByFhirId($query, string $fhirId)
    {
        return $query->where('fhir_id', $fhirId);
    }

    public function practitioners(): BelongsToMany
    {
        return $this->belongsToMany(
            FhirPractitioner::class,
            'fhir_practitioner_patient',
            'patient_id',
            'practitioner_id'
        )
            ->withPivot([
                'assigned_by',
                'status',
                'assigned_at',
                'revoked_at',
            ])
            ->withTimestamps();
    }

    public function activePractitioners(): BelongsToMany
    {
        return $this->practitioners()
            ->wherePivot('status', 'active');
    }

    public function encounters()
    {
        return $this->hasMany(FhirEncounter::class, 'patient_id');
    }

    public function conditions()
    {
        return $this->hasMany(FhirCondition::class, 'patient_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(FhirAppointment::class, 'patient_id');
    }
}
