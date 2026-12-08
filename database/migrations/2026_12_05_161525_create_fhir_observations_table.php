<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_observations', function (Blueprint $table) {
            $table->id();

            // FHIR logical resource ID
            $table->uuid('fhir_id')->unique();

            // Complete FHIR Observation resource
            $table->json('resource');

            // FHIR resource version
            $table->unsignedInteger('version_id')->default(1);

            $table->timestamps();
            $table->softDeletes();

            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_observations');
    }
};
