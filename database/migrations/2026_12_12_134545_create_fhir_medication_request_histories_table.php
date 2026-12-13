<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_medication_request_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medication_request_id')
                ->constrained('fhir_medication_requests')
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

            $table->unique(
                ['medication_request_id', 'version_id'],
                'medication_request_history_version_unique'
            );

            $table->index('fhir_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_medication_request_histories');
    }
};
