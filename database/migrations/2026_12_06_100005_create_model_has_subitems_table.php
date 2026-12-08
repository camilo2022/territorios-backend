<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivote polimórfico de muchos a muchos entre un valor de catálogo y cualquier registro:
 * Rango ↔ Asignación, Tipo de persona ↔ Tipo de documento, Persona ↔ Asignación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_has_subitems', function (Blueprint $table) {
            $table->foreignId('subitem_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('model_type', 30);
            $table->unsignedBigInteger('model_id');
            $table->index(['model_type', 'model_id']);
            $table->unique(['subitem_id', 'model_id', 'model_type'], 'model_has_subitems_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_subitems');
    }
};
