<?php

use App\Models\Congregation;
use App\Models\Neighborhood;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Territorio (subterritorio) = las manzanas que se escojan (sin límite) de los barrios asignados a una congregación.
 * Cada manzana está en UN solo territorio. Los polígonos viajan y se guardan como GeoJSON (coordenadas [longitud, latitud]); el centro se calcula al guardar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('territories', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(Congregation::class)->comment('Congregación')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Neighborhood::class)->nullable()->comment('Barrio principal (el de sus manzanas)')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->string('number', 20)->comment('Número');
            $table->string('name')->comment('Nombre');
            $table->string('color', 9)->default('#1857b6')->comment('Color en el mapa');
            $table->json('geometry')->nullable()->comment('Unión de sus manzanas (se calcula sola)');
            $table->decimal('center_lat', 10, 7)->nullable()->comment('Latitud del centro');
            $table->decimal('center_lng', 10, 7)->nullable()->comment('Longitud del centro');
            $table->string('status', 20)->default('pending')->comment('Estado: pending, in_progress o completed');
            $table->date('last_worked_at')->nullable()->comment('Último día trabajado');
            $table->date('last_completed_at')->nullable()->comment('Último día en que se completó');
            $table->text('notes')->nullable()->comment('Notas');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
            $table->unique(['congregation_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('territories');
    }
};
