<?php

use App\Models\Block;
use App\Models\Outing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manzanas que quedan por trabajar en una salida. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outing_blocks', function (Blueprint $table) {
            $table->foreignIdFor(Outing::class)->comment('Salida')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Block::class)->comment('Manzana')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->primary(['outing_id', 'block_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outing_blocks');
    }
};
