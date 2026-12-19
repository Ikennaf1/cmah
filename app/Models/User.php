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

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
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

    public function getProfileAttribute(): array
    {
        $this->loadMissing(['roles', 'permissions', 'practitioner']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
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
