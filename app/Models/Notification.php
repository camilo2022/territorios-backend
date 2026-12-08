<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Notificación de UN usuario destinatario (pantalla "Eventos" y campana). Se crea con App\Services\NotificationService:
 * una fila por usuario, con su propio read_at.
 */
class Notification extends Model
{
    /** Tipo => [etiqueta, ícono Feather, tono] (la app usa el ícono y el tono). */
    public const TYPES = [
        'congregation_created' => ['Congregación creada', 'flag', 'info'],
        'congregation_updated' => ['Congregación editada', 'edit-3', 'gray'],
        'neighborhood_assigned' => ['Barrio asignado a la congregación', 'map', 'purple'],
        'territory_created' => ['Territorio creado', 'layers', 'info'],
        'outing_created' => ['Salida semanal programada', 'calendar', 'warning'],
        'outing_territory' => ['Territorio asignado a una salida', 'navigation', 'warning'],
        'territory_worked' => ['Territorio trabajado', 'check-circle', 'success'],
        'person_created' => ['Persona registrada', 'user-plus', 'info'],
    ];

    protected $fillable = ['notification_type_id', 'user_id', 'congregation_id', 'title', 'message', 'path', 'model_type', 'model_id', 'read_at'];

    protected $casts = ['read_at' => 'datetime:Y-m-d H:i:s', 'created_at' => 'datetime:Y-m-d H:i:s', 'updated_at' => 'datetime:Y-m-d H:i:s'];

    /** Solo las del usuario indicado (por defecto, el autenticado). */
    public function scopeMine(Builder $query, ?User $user = null): Builder
    {
        return $query->where($this->getTable().'.user_id', ($user ?? auth('sanctum')->user())?->id ?? 0);
    }

    /** Cuántas notificaciones sin leer tiene el usuario. */
    public static function unreadFor(User $user): int
    {
        return static::mine($user)->whereNull('read_at')->count();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(NotificationType::class, 'notification_type_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }
}
