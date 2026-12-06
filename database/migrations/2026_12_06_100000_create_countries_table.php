<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Países (catálogo de revent: database/seeders/data/countries.json). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('iso3', 3)->nullable();
            $table->string('iso2', 2)->nullable();
            $table->string('numeric_code', 3)->nullable();
            $table->string('phone_code', 5)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('currency_name', 50)->nullable();
            $table->string('currency_symbol', 10)->nullable();
            $table->string('tld', 5)->nullable();
            $table->string('native', 100)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('emoji', 10)->nullable();   // bandera
            $table->string('emoji_u', 30)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
