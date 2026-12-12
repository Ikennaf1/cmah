<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Models\FhirAppointment;

class FhirPractitioner extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'fhir_practitioners';

    protected $fillable = [
        'fhir_id',
        'resource',
        'version_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'resource' => 'array',
            'version_id' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(
            FhirPatient::class,
            'fhir_practitioner_patient',
            'practitioner_id',
            'patient_id'
        )
            ->withPivot([
                'assigned_by',
                'status',
                'assigned_at',
                'revoked_at',
            ])
            ->withTimestamps();
    }

    public function activePatients(): BelongsToMany
    {
        return $this->patients()
            ->wherePivot('status', 'active');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(FhirAppointment::class, 'practitioner_id');
    }

    /**
     * Get the FHIR logical ID.
     */
    public function getFhirId(): string
    {
        return $this->fhir_id;
    }

    /**
     * Get the complete FHIR resource.
     */
    public function getFhirResource(): array
    {
        return $this->resource ?? [];
    }

    /**
     * Set the complete FHIR resource.
     */
    public function setFhirResource(array $resource): void
    {
        $this->resource = $resource;
    }

    /**
     * Increment the resource version.
     */
    public function incrementVersion(): void
    {
        $this->version_id++;
    }

    /**
     * Scope: Find by FHIR logical ID.
     */
    public function scopeByFhirId($query, string $fhirId)
    {
        return $query->where('fhir_id', $fhirId);
    }
}
