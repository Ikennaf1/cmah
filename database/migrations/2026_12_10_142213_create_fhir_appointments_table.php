<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_appointments', function (Blueprint $table) {
            $table->id();

            $table->uuid('fhir_id')->unique();

            $table->foreignId('patient_id')
                ->constrained('fhir_patients')
                ->restrictOnDelete();

            $table->foreignId('practitioner_id')
                ->constrained('fhir_practitioners')
                ->restrictOnDelete();

            $table->json('resource');

            $table->unsignedInteger('version_id')->default(1);
            
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();

            $table->string('schedule_status', 30)->nullable();

            $table->index(
                ['practitioner_id', 'schedule_status', 'start_at', 'end_at'],
                'appointments_schedule_conflict_index'
            );

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('patient_id');
            $table->index('practitioner_id');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_appointments');
    }
};
