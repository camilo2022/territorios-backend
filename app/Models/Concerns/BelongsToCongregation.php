<?php

namespace App\Models\Concerns;

use App\Support\Congregations;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cada usuario solo ve lo de sus congregaciones (pivote model_has_congregations). Los usuarios sin congregaciones
 * (administración global) lo ven todo. Al crear, si no viene congregation_id se usa la primera del usuario.
 */
trait BelongsToCongregation
{
    protected static function bootBelongsToCongregation(): void
    {
        static::addGlobalScope('congregation', function (Builder $builder) {
            if ($ids = Congregations::ids()) {
                $builder->whereIn($builder->getModel()->getTable().'.congregation_id', $ids);
            }
        });

        static::creating(function ($model) {
            if (! $model->congregation_id && ($ids = Congregations::ids())) {
                $model->congregation_id = $ids[0];
            }
        });
    }
}
