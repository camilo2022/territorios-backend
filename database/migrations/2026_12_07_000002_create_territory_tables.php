<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Territorio (tarjeta de predicación) = 1 a 5 manzanas contiguas de los barrios asignados a una congregación.
 * Las manzanas son el catálogo de cada barrio; cada una es de UNA congregación a la vez (o libre) y está en UN solo territorio.
 * Los polígonos viajan y se guardan como GeoJSON (coordenadas [longitud, latitud]); el centro se calcula al guardar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('territories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('neighborhood_id')->nullable()->constrained()->nullOnDelete(); // barrio principal (el de sus manzanas)
            $table->string('number', 20);
            $table->string('name');
            $table->string('color', 9)->default('#1857b6');
            $table->json('geometry')->nullable(); // unión de sus manzanas (se calcula sola)
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->string('status', 20)->default('pending'); // pending | in_progress | completed
            $table->date('last_worked_at')->nullable();
            $table->date('last_completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['congregation_id', 'number']);
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('neighborhood_id')->constrained()->cascadeOnDelete();
            // Congregación dueña de la manzana (un barrio se puede repartir por manzanas entre congregaciones); null = libre
            $table->foreignId('congregation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('territory_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('source', 10)->default('manual'); // manual | import | osm
            $table->string('source_ref', 32)->nullable();    // osm: "lat,lng" del centro con 5 decimales
            $table->json('geometry')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->date('last_worked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['neighborhood_id', 'code']);
            $table->index('source_ref');
            $table->index(['center_lat', 'center_lng']);
        });

        Schema::create('meeting_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->json('location')->nullable(); // GeoJSON Point [lng, lat]
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('territory_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('territory_id')->constrained()->cascadeOnDelete();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->timestamps();
        });

        // Salida semanal: día y hora, punto de encuentro, capitán y el territorio (ya definido) que se va a predicar
        Schema::create('outings', function (Blueprint $table) {
            $table->id();
            $table->dateTime('scheduled_at');
            $table->foreignId('territory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meeting_point_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('captain_id')->constrained('users');
            $table->foreignId('auxiliary_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('scheduled'); // scheduled | completed | cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('scheduled_at');
        });

        Schema::create('outing_blocks', function (Blueprint $table) {
            $table->foreignId('outing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('block_id')->constrained()->cascadeOnDelete();
            $table->primary(['outing_id', 'block_id']);
        });

        Schema::create('preaching_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable()->unique(); // idempotencia del modo sin conexión
            $table->foreignId('outing_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('territory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('captain_id')->constrained('users');
            $table->foreignId('cycle_id')->nullable()->constrained('territory_cycles')->nullOnDelete();
            $table->date('performed_on');
            $table->boolean('completed')->default(false);
            $table->unsignedSmallInteger('participants')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('performed_on');
        });

        Schema::create('preaching_record_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preaching_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('block_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20); // complete | partial
            $table->string('note')->nullable();
            $table->unique(['preaching_record_id', 'block_id']);
        });

        Schema::create('do_not_visit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('territory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('block_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address');
            $table->string('reason')->nullable();
            $table->date('noted_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Notificaciones (pantalla "Eventos" y campana): una fila por evento de negocio, de una congregación.
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 40); // ver App\Models\Notification::TYPES
            $table->string('title');
            $table->string('message', 500);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // quién lo hizo
            $table->string('subject_type', 30)->nullable(); // territory | outing | congregation
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['congregation_id', 'created_at']);
        });

        // Lectura de notificaciones por usuario (para el contador de la campana)
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('notifications_read_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('notifications_read_at'));
        foreach (['notifications', 'do_not_visit', 'preaching_record_blocks', 'preaching_records', 'outing_blocks', 'outings', 'territory_cycles', 'meeting_points', 'blocks', 'territories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
