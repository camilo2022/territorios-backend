<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catálogo de tipos de notificación (eventos de negocio). Sus llaves coinciden con App\Models\Notification::TYPES. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_types', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->string('key', 40)->unique()->comment('Llave del evento (ver Notification::TYPES)');
            $table->string('name')->comment('Nombre');
            $table->string('description')->nullable()->comment('Descripción');
            $table->boolean('active')->default(true)->comment('Si está inactivo no se crean notificaciones de este tipo');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_types');
    }
};
