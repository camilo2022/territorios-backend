<?php

namespace App\Models\Concerns;

use App\Support\Congregations;
use Illuminate\Database\Eloquent\Builder;

/** Salidas, registros y direcciones de no visitar heredan la congregación de su territorio. */
trait ScopedThroughTerritory
{
    protected static function bootScopedThroughTerritory(): void
    {
        static::addGlobalScope('through_territory', function (Builder $builder) {
            if (Congregations::ids()) {
                $builder->whereHas('territory');
            }
        });
    }
}
