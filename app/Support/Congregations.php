<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Congregaciones del usuario autenticado (pivote model_has_congregations, model_type 'user').
 * - Sin congregaciones = administración global: ve todo.
 * - Con una o varias: solo ve lo de esas. La congregación "activa" para crear algo es la que manda la app
 *   (`congregation_id`, validada contra las suyas) o, si no manda, la primera.
 */
class Congregations
{
    /** @return array<int> ids de las congregaciones del usuario (vacío = global o sin sesión). */
    public static function ids(?User $user = null): array
    {
        $user ??= auth('sanctum')->user();
        if (! $user) {
            return [];
        }
        // Se recuerda por objeto de usuario durante la petición (los filtros globales lo consultan muchas veces)
        self::$cache ??= new \WeakMap;
        if (! isset(self::$cache[$user])) {
            self::$cache[$user] = self::pivot('user')->where('model_id', $user->id)->orderBy('congregation_id')->pluck('congregation_id')->map(fn ($id) => (int) $id)->all();
        }

        return self::$cache[$user];
    }

    private static ?\WeakMap $cache = null;

    /** Olvida lo recordado (al cambiar las congregaciones de un usuario). */
    public static function forget(?User $user = null): void
    {
        $user ? self::$cache?->offsetUnset($user) : self::$cache = null;
    }

    public static function isGlobal(?User $user = null): bool
    {
        return (bool) ($user ?? auth('sanctum')->user()) && ! self::ids($user);
    }

    /**
     * Congregación con la que se crea algo. Si el usuario pide una que no es suya, error 422.
     * Un usuario global devuelve la pedida (puede ser null: entonces la regla de validación debe exigirla).
     */
    public static function resolve(mixed $requested, ?User $user = null): ?int
    {
        $requested = blank($requested) ? null : (int) $requested;
        $ids = self::ids($user);
        if (! $ids) {
            return $requested;
        }
        if ($requested && ! in_array($requested, $ids, true)) {
            throw new \DomainException('No perteneces a esa congregación.');
        }

        return $requested ?? $ids[0];
    }

    /** Filas del pivote model_has_congregations de un tipo ('user' | 'neighborhood'). */
    public static function pivot(string $type)
    {
        return DB::table('model_has_congregations')->where('model_type', $type);
    }

    /** Ids de los barrios asignados a las congregaciones indicadas. */
    public static function neighborhoodIds(array $congregations): array
    {
        return self::pivot('neighborhood')->whereIn('congregation_id', $congregations ?: [0])->pluck('model_id')->map(fn ($id) => (int) $id)->all();
    }
}
