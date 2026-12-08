<?php

use App\Models\Congregation;
use App\Models\Neighborhood;
use App\Models\Territory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manzanas: el catálogo de cada barrio. Cada una es de UNA congregación a la vez (o libre) y está en UN solo territorio. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocks', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(Neighborhood::class)->comment('Barrio')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // Congregación dueña de la manzana (un barrio se puede repartir por manzanas entre congregaciones); null = libre
            $table->foreignIdFor(Congregation::class)->nullable()->comment('Congregación dueña de la manzana (vacío = libre)')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->foreignIdFor(Territory::class)->nullable()->comment('Territorio al que pertenece')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->string('code', 30)->comment('Código');
            $table->string('source', 10)->default('manual')->comment('Origen: manual, import u osm');
            $table->string('source_ref', 32)->nullable()->comment('OSM: "lat,lng" del centro con 5 decimales');
            $table->json('geometry')->nullable()->comment('Polígono (GeoJSON)');
            $table->decimal('center_lat', 10, 7)->nullable()->comment('Latitud del centro');
            $table->decimal('center_lng', 10, 7)->nullable()->comment('Longitud del centro');
            $table->unsignedSmallInteger('sort_order')->default(0)->comment('Orden dentro del barrio');
            $table->unsignedSmallInteger('buildings_count')->nullable()->comment('Edificios de OSM dentro de la cuadra (0 = sin construcciones)');
            $table->text('notes')->nullable()->comment('Notas');
            $table->date('last_worked_at')->nullable()->comment('Último día trabajada');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
            $table->unique(['neighborhood_id', 'code']);
            $table->index('source_ref');
            $table->index(['center_lat', 'center_lng']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
