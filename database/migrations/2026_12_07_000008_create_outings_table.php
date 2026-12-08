<?php

use App\Models\Person;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Salida semanal: día y hora, capitán, anfitrión (su dirección es el punto de encuentro) y el territorio (ya definido) que se va a predicar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outings', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->dateTime('scheduled_at')->comment('Fecha y hora de la salida');
            $table->foreignIdFor(Territory::class)->comment('Territorio a predicar')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Person::class, 'captain_id')->comment('Capitán (el usuario de esa persona ve la salida)')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignIdFor(Person::class, 'auxiliary_id')->nullable()->comment('Auxiliar')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->foreignIdFor(Person::class, 'host_person_id')->nullable()->comment('Anfitrión: la salida es en la casa de esta persona')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->string('status', 20)->default('scheduled')->comment('Estado: scheduled, completed o cancelled');
            $table->text('notes')->nullable()->comment('Notas');
            $table->foreignIdFor(User::class, 'created_by')->nullable()->comment('Usuario que la programó')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->timestamp('deleted_at')->nullable()->comment('Fecha de desactivación');
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outings');
    }
};
