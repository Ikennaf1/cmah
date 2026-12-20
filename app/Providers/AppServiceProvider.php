<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\FhirObservation;
use App\Policies\FhirObservationPolicy;
use App\Models\FhirCondition;
use App\Policies\ConditionPolicy;
use App\Models\FhirAppointment;
use App\Policies\AppointmentPolicy;
use App\Models\FhirMedicationRequest;
use App\Policies\MedicationRequestPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can() and @can()
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        Gate::before(function ($user, $ability) {
            return $user->hasRole('admin') ? true : null;
        });

        Gate::policy(FhirObservation::class, FhirObservationPolicy::class);

        Gate::policy(FhirCondition::class, ConditionPolicy::class);

        Gate::policy(FhirAppointment::class, AppointmentPolicy::class);

        Gate::policy(FhirMedicationRequest::class, MedicationRequestPolicy::class);
        //
    }
}
