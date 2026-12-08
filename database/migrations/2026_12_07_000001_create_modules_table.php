<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulos del menú de navegación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->string('name')->unique()->comment('Nombre');
            $table->string('icon')->comment('Ícono');
            $table->unsignedSmallInteger('sort_order')->default(0)->comment('Orden en el menú');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
