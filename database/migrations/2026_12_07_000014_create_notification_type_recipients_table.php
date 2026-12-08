<?php

use App\Models\NotificationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A quién le llega cada tipo de notificación: un usuario, un permiso, un rol, un rango o una asignación. Sin filas = todos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_type_recipients', function (Blueprint $table) {
            $table->id()->comment('Identificador');
            $table->foreignIdFor(NotificationType::class)->comment('Tipo de notificación')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('recipient_type', 20)->comment('Destinatario: user, permission, role, rank o assignment');
            $table->unsignedBigInteger('recipient_id')->comment('Identificador del usuario, permiso, rol, rango o asignación');
            $table->unique(['notification_type_id', 'recipient_type', 'recipient_id'], 'notification_type_recipients_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_type_recipients');
    }
};
