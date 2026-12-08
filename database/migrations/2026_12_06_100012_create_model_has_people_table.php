<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivote polimórfico persona ↔ registro:
 *  - model_type 'group': miembros de un grupo (una persona en un solo grupo).
 *  - model_type 'person': familia; model_id es el cabeza y person_id el familiar, con su parentesco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_has_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('model_type', 30);
            $table->unsignedBigInteger('model_id');
            $table->foreignId('kinship_id')->nullable()->constrained('subitems')->nullOnDelete();
            $table->timestamps();
            $table->unique(['person_id', 'model_id', 'model_type'], 'model_has_people_unique');
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_people');
    }
};
