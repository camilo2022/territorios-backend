<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** Las reglas `exists` van directo a la base y no pasan por los filtros de congregación: aquí se aplican a mano. */
class Scope
{
    public static function exists(string $table): Exists
    {
        $rule = Rule::exists($table, 'id');
        $ids = Congregations::ids();
        if (! $ids) {
            return $rule;
        }

        return match ($table) {
            // Barrios: los asignados (todo o en parte) a sus congregaciones; manzanas: las de sus congregaciones (default)
            'neighborhoods' => $rule->whereIn('id', Congregations::neighborhoodIds($ids) ?: [0]),
            'congregations' => $rule->whereIn('id', $ids),
            // Usuarios: los que comparten alguna congregación
            'users' => $rule->whereIn('id', Congregations::pivot('user')->whereIn('congregation_id', $ids)->pluck('model_id')->all() ?: [0]),
            default => $rule->whereIn('congregation_id', $ids),
        };
    }
}
