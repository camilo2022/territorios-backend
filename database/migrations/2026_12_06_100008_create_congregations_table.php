<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Congregaciones: ciudad, salón del reino, código y horario de reunión (entre semana y fin de semana). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congregations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name')->unique();
            $table->foreignId('city_id')->constrained('cities');
            $table->foreignId('kingdom_hall_id')->nullable()->constrained('kingdom_halls')->nullOnDelete();
            $table->unsignedTinyInteger('weekday_meeting_day')->nullable(); // 0 = domingo … 6 = sábado
            $table->time('weekday_meeting_time')->nullable();
            $table->unsignedTinyInteger('weekend_meeting_day')->nullable();
            $table->time('weekend_meeting_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('congregations');
    }
};
