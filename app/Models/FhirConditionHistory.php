<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FhirConditionHistory extends Model
{
    protected $fillable = [
        'condition_id',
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

    public function condition()
    {
        return $this->belongsTo(FhirCondition::class, 'condition_id')
            ->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
