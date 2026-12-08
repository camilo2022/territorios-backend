<?php

use App\Models\Module;
use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Submódulos (pantallas) de cada módulo; cada uno exige un permiso para verse. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submodules', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->string('name')->unique()->comment('Nombre');
            $table->string('url')->unique()->comment('Ruta de la pantalla');
            $table->string('icon')->comment('Ícono');
            $table->unsignedSmallInteger('sort_order')->default(0)->comment('Orden dentro del módulo');
            $table->foreignIdFor(Module::class)->comment('Módulo')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Permission::class)->unique()->comment('Permiso que da acceso')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submodules');
    }
};
