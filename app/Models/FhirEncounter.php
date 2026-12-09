<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use App\Models\FhirEncounterHistory;

class FhirEncounter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'fhir_id',
        'patient_id',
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

    public function patient(): BelongsTo
    {
        return $this->belongsTo(FhirPatient::class, 'patient_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeByFhirId(
        Builder $query,
        string $fhirId
    ): Builder {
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

    public function history()
    {
        return $this->hasMany(
            FhirEncounterHistory::class,
            'encounter_id'
        )->orderByDesc('version_id');
    }
}
