<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_appointment_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('appointment_id')
                ->constrained('fhir_appointments')
                ->cascadeOnDelete();

            $table->uuid('fhir_id');

            $table->unsignedInteger('version_id');

            $table->json('resource');

            $table->string('action', 20);

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['appointment_id', 'version_id']);
            $table->index('fhir_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_appointment_histories');
    }
};
