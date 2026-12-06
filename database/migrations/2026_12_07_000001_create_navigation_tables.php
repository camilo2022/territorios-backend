<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Spatie no trae título ni descripción: se agregan para mostrarlos en la app (igual que kanri)
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('title')->nullable()->after('name');
            $table->string('description')->nullable()->after('title');
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->string('title')->nullable()->after('name');
            $table->string('description')->nullable()->after('title');
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('submodules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('url')->unique();
            $table->string('icon');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('module_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('permission_id')->unique()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('submodules');
        Schema::dropIfExists('modules');
    }
};
