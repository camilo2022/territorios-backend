<?php

use App\Models\Territory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ciclos de un territorio: desde que se empieza a trabajar hasta que se completa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('territory_cycles', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(Territory::class)->comment('Territorio')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->date('started_at')->comment('Inicio del ciclo');
            $table->date('ended_at')->nullable()->comment('Fin del ciclo (vacío = abierto)');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('territory_cycles');
    }
};
