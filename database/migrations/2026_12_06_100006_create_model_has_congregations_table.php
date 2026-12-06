<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivote polimórfico de muchos a muchos (modelo ModelHasCongregation), como model_has_roles de spatie:
 *  - model_type 'user': usuarios de la congregación (un usuario puede tener varias; sin ninguna = administración global).
 *  - model_type 'neighborhood': barrios asignados a la congregación, todo el barrio o solo una parte (`partial`).
 *    Un barrio se puede repartir entre varias congregaciones: la asignación efectiva es por manzana
 *    (blocks.congregation_id), y cada manzana es de una sola congregación a la vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_has_congregations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->string('model_type', 30); // alias del morph map: user | neighborhood
            $table->unsignedBigInteger('model_id');
            $table->boolean('partial')->default(false); // barrios: true = solo algunas manzanas (las que tienen blocks.congregation_id)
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
