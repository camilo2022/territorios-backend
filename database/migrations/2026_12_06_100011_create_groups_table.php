<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Grupos de una congregación con capitán y subcapitán (personas). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name')->nullable();
            $table->foreignId('captain_id')->nullable()->constrained('people')->nullOnDelete();
            $table->foreignId('assistant_id')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['congregation_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
