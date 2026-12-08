<?php

use App\Models\Congregation;
use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Notificaciones (pantalla "Eventos" y campana): UNA FILA POR USUARIO DESTINATARIO, con su propia fecha de lectura. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(NotificationType::class)->comment('Tipo de notificación')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(User::class)->comment('Destinatario')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignIdFor(Congregation::class)->nullable()->comment('Congregación del evento')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('title')->comment('Título');
            $table->text('message')->comment('Mensaje');
            $table->string('path')->nullable()->comment('Pantalla a la que lleva');
            $table->string('model_type')->nullable()->comment('Tipo de registro de origen (alias del morph map)');
            $table->unsignedBigInteger('model_id')->nullable()->comment('Registro de origen');
            $table->timestamp('read_at')->nullable()->comment('Fecha de lectura');
            $table->timestamp('created_at')->nullable()->comment('Fecha de creación');
            $table->timestamp('updated_at')->nullable()->comment('Fecha de actualización');
            $table->index(['user_id', 'read_at']);
            $table->index(['notification_type_id', 'created_at']);
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
