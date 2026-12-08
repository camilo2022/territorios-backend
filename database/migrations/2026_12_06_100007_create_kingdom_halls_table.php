<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Salón del reino: el barrio trae su ciudad, departamento y país. Lo pueden usar varias congregaciones. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kingdom_halls', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('neighborhood_id')->constrained('neighborhoods');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kingdom_halls');
    }
};
