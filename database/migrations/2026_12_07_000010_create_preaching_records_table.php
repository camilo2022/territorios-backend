<?php

use App\Models\Outing;
use App\Models\Person;
use App\Models\Territory;
use App\Models\TerritoryCycle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de predicación: lo que se trabajó de un territorio en una fecha (con o sin salida programada). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preaching_records', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->uuid('client_uuid')->nullable()->unique()->comment('Identificador del dispositivo (idempotencia del modo sin conexión)');
            $table->foreignIdFor(Outing::class)->nullable()->comment('Salida')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->foreignIdFor(Territory::class)->comment('Territorio')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Person::class, 'captain_id')->nullable()->comment('Persona que registró (capitán de la salida)')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->foreignIdFor(TerritoryCycle::class, 'cycle_id')->nullable()->comment('Ciclo del territorio')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->date('performed_on')->comment('Fecha trabajada');
            $table->boolean('completed')->default(false)->comment('Se completó el territorio');
            $table->unsignedSmallInteger('participants')->nullable()->comment('Participantes');
            $table->unsignedSmallInteger('duration_minutes')->nullable()->comment('Duración en minutos');
            $table->text('observations')->nullable()->comment('Observaciones');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
            $table->index('performed_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preaching_records');
    }
};
