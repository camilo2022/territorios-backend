<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Valores de cada catálogo (una sola tabla para todos, filtrada por item_id en cada modelo). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subitems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['item_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subitems');
    }
};
