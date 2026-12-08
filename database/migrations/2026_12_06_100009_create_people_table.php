<?php

use App\Models\Country;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Personas (publicadores). Una persona es de UNA congregación; el usuario es aparte y solo apunta a su persona. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained('congregations');
            $table->foreignId('person_type_id')->nullable()->constrained('subitems');
            $table->foreignId('document_type_id')->nullable()->constrained('subitems');
            $table->string('document', 30)->nullable()->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('second_last_name', 80)->nullable();
            $table->foreignId('gender_id')->nullable()->constrained('subitems');
            $table->foreignId('marital_status_id')->nullable()->constrained('subitems');
            $table->foreignId('rank_id')->nullable()->constrained('subitems');
            $table->date('birth_date')->nullable();
            $table->date('baptism_date')->nullable();
            $table->string('email')->nullable();
            $table->foreignIdFor(Country::class, 'dialing_country_id')->nullable()->comment('Pais del numero de telefono')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->string('phone', 30)->nullable();
            $table->foreignId('nationality_id')->nullable()->constrained('countries');
            $table->nullableMorphs('birth_location');     // país | departamento | ciudad
            $table->nullableMorphs('residence_location'); // algunos países llegan solo a departamento o municipio
            $table->foreignId('residence_neighborhood_id')->nullable()->constrained('neighborhoods')->nullOnDelete();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['congregation_id', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
