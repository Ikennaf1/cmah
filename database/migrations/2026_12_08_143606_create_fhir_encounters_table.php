<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_encounters', function (Blueprint $table) {
            $table->id();

            $table->uuid('fhir_id')->unique();

            // Internal relationship to the FHIR Patient record.
            $table->foreignId('patient_id')
                ->constrained('fhir_patients')
                ->restrictOnDelete();

            // Complete FHIR R4 Encounter resource.
            $table->json('resource');

            $table->unsignedInteger('version_id')->default(1);

            // User account that created the Encounter.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('patient_id');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_encounters');
    }
};
