<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\FhirPatient;
use App\Models\FhirPractitioner;
use App\Models\FhirEncounter;
use App\Models\User;
use App\Models\FhirMedicationRequestHistory;

class FhirMedicationRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'fhir_id',
        'patient_id',
        'practitioner_id',
        'encounter_id',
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

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function patient(): BelongsTo
    {
        return $this->belongsTo(FhirPatient::class, 'patient_id');
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(FhirPractitioner::class, 'practitioner_id');
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(FhirEncounter::class, 'encounter_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(
            FhirMedicationRequestHistory::class,
            'medication_request_id'
        )->orderByDesc('version_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeByFhirId($query, string $fhirId)
    {
        return $query->where('fhir_id', $fhirId);
    }

    /*
    |--------------------------------------------------------------------------
    | FHIR Helpers
    |--------------------------------------------------------------------------
    */

    public function getResourceTypeAttribute(): string
    {
        return 'MedicationRequest';
    }

    public function getFhirVersionIdAttribute(): string
    {
        return (string) $this->version_id;
    }

    public function incrementVersion(): int
    {
        $this->version_id++;

        $this->save();

        return $this->version_id;
    }
}
