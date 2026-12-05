<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fhir_patients', function (Blueprint $table) {
            $table->id();

            // FHIR logical ID
            $table->uuid('fhir_id')->unique();

            // Complete FHIR R4 Patient resource
            $table->json('resource');

            // FHIR versionId
            $table->unsignedInteger('version_id')->default(1);

            // User ID of patient registrar
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fhir_patients');
    }
};
