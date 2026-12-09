<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_conditions', function (Blueprint $table) {
            $table->id();

            $table->uuid('fhir_id')->unique();

            // Internal relationship to the Patient.
            $table->foreignId('patient_id')
                ->constrained('fhir_patients')
                ->restrictOnDelete();

            // Optional internal relationship to an Encounter.
            $table->foreignId('encounter_id')
                ->nullable()
                ->constrained('fhir_encounters')
                ->restrictOnDelete();

            // Complete FHIR R4 Condition resource.
            $table->json('resource');

            $table->unsignedInteger('version_id')->default(1);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('patient_id');
            $table->index('encounter_id');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_conditions');
    }
};
