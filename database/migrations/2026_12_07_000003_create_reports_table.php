<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes dinámicos (como los de kanri): cada fila es un reporte definido por configuración (`settings`: modelo base,
 * grupos de columnas y filtros). Para agregar un reporte basta insertar una fila (ver ReportsSeeder) y darle su permiso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->string('icon', 30)->default('bar-chart-2');
            $table->string('permission', 100); // permiso para generarlo (reports.view.xxx)
            $table->longText('settings'); // JSON como texto: MySQL reordena las claves de las columnas JSON y aquí importa el orden de columnas y filtros
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
