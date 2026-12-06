<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCongregation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento de negocio que se muestra en "Eventos" (y la campana). Se crea con App\Services\NotificationService.
 * Cada congregación solo ve las suyas; la administración global, todas.
 */
class Notification extends Model
{
    use BelongsToCongregation;

    /** Tipo => [etiqueta, ícono Feather, tono] (la app usa el ícono y el tono). */
    public const TYPES = [
        'congregation_created' => ['Congregación creada', 'flag', 'info'],
        'congregation_updated' => ['Congregación editada', 'edit-3', 'gray'],
        'neighborhood_assigned' => ['Barrio asignado a la congregación', 'map', 'purple'],
        'territory_created' => ['Territorio creado', 'layers', 'info'],
        'outing_created' => ['Salida semanal programada', 'calendar', 'warning'],
        'outing_territory' => ['Territorio asignado a una salida', 'navigation', 'warning'],
        'territory_worked' => ['Territorio trabajado', 'check-circle', 'success'],
    ];

    protected $fillable = ['congregation_id', 'type', 'title', 'message', 'user_id', 'subject_type', 'subject_id', 'data', 'created_at'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime:Y-m-d H:i:s', 'updated_at' => 'datetime:Y-m-d H:i:s'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }
}
