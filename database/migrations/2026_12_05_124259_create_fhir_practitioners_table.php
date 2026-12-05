<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_practitioners', function (Blueprint $table) {
            $table->id();

            // FHIR logical resource ID
            $table->uuid('fhir_id')->unique();

            // Complete FHIR R4 Practitioner resource
            $table->json('resource');

            // FHIR resource version
            $table->unsignedInteger('version_id')->default(1);

            // ID on the user table
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->unique();

            $table->timestamps();
            $table->softDeletes();

            // Useful for resource retrieval and filtering
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_practitioners');
    }
};
