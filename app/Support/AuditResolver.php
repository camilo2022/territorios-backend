<?php

namespace App\Support;

use OwenIt\Auditing\Models\Audit;

/**
 * Auditoría: qué registros tienen algo que mostrar en su historial (mismo criterio que kanri-backend).
 */
class AuditResolver
{
    /** Eventos que el historial muestra: editar, asociar o sincronizar sin valores no dice qué pasó. */
    public static function withChanges($query)
    {
        return $query->where(fn ($events) => $events->whereNotIn('event', ['updated', 'attach', 'detach', 'sync'])
            ->orWhereRaw("COALESCE(old_values, '[]') NOT IN ('[]', '{}')")
            ->orWhereRaw("COALESCE(new_values, '[]') NOT IN ('[]', '{}')"));
    }

    /**
     * Registros del modelo que tienen algo que mostrar en su historial, en una consulta: [id => true].
     *
     * @return array<int, true>
     */
    public static function auditedIds(string $class, array $ids): array
    {
        if (! $ids) {
            return [];
        }

        return self::withChanges(Audit::query()->where('auditable_type', (new $class)->getMorphClass())->whereIn('auditable_id', $ids))
            ->distinct()->pluck('auditable_id')->mapWithKeys(fn ($id) => [$id => true])->all();
    }
}
