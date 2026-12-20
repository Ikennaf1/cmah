<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\FhirPractitioner;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';
    public const ACCOUNT_ACTIVE = 'active';
    public const ACCOUNT_INACTIVE = 'inactive';

    protected $fillable = [
        'name',
        'email',
        'password',
        'approval_status',
        'account_status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'approved_at' => 'datetime',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(
            new \App\Notifications\ResetPasswordNotification($token)
        );
    }

    public function practitioner()
    {
        return $this->hasOne(FhirPractitioner::class, 'user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function isActive(): bool
    {
        return $this->account_status === self::ACCOUNT_ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this->account_status === self::ACCOUNT_INACTIVE;
    }

    public function getProfileAttribute(): array
    {
        $this->loadMissing(['roles', 'permissions', 'practitioner']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'approval_status' => $this->approval_status,
            'account_status' => $this->account_status,
            'approved_at' => $this->approved_at,
            'roles' => $this->getRoleNames()->values(),
            'permissions' => $this->getAllPermissions()
                ->pluck('name')
                ->values(),
            'practitioner' => $this->practitioner
                ? [
                    'id' => $this->practitioner->id,
                    'fhir_id' => $this->practitioner->fhir_id,
                ]
                : null,
        ];
    }
}
