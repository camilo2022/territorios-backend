<?php

use App\Models\Block;
use App\Models\PreachingRecord;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manzanas trabajadas en un registro de predicación (completas o a medias). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preaching_record_blocks', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(PreachingRecord::class)->comment('Registro de predicación')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Block::class)->comment('Manzana')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('status', 20)->comment('Estado: complete o partial');
            $table->string('note')->nullable()->comment('Nota');
            $table->unique(['preaching_record_id', 'block_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preaching_record_blocks');
    }
};
