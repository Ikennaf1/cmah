<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FhirObservation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'fhir_observations';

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

    public function getFhirId(): string
    {
        return $this->fhir_id;
    }

    public function getFhirResource(): array
    {
        return $this->resource ?? [];
    }

    public function setFhirResource(array $resource): void
    {
        $this->resource = $resource;
    }

    public function incrementVersion(): void
    {
        $this->version_id++;
    }

    public function scopeByFhirId($query, string $fhirId)
    {
        return $query->where('fhir_id', $fhirId);
    }
}
