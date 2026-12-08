<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_practitioner_patient', function (Blueprint $table) {
            $table->id();

            $table->foreignId('practitioner_id')
                ->constrained('fhir_practitioners')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('fhir_patients')
                ->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 20)->default('active');

            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->unique(['practitioner_id', 'patient_id']);

            $table->index(['practitioner_id', 'status']);
            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_practitioner_patient');
    }
};
