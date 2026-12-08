<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivote polimórfico congregación ↔ registro:
 *  - model_type 'user': congregaciones que administra un usuario (sin ninguna = administración global).
 *  - model_type 'neighborhood': barrios asignados a la congregación, completos o parciales (`partial`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_has_congregations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->string('model_type', 30);
            $table->unsignedBigInteger('model_id');
            $table->boolean('partial')->default(false);
            $table->timestamps();
            $table->unique(['congregation_id', 'model_type', 'model_id'], 'model_has_congregations_unique');
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_congregations');
    }
};
