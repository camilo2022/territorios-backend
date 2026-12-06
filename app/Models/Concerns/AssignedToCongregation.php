<?php

namespace App\Models\Concerns;

use App\Support\Congregations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Barrios y manzanas: un usuario con congregaciones solo ve los barrios asignados a ellas (y sus manzanas).
 * La administración global ve todo el catálogo. `$assignedColumn` es la columna que apunta al barrio
 * ('id' en barrios, 'neighborhood_id' en manzanas).
 */
trait AssignedToCongregation
{
    protected static function bootAssignedToCongregation(): void
    {
        static::addGlobalScope('congregation', function (Builder $builder) {
            if ($ids = Congregations::ids()) {
                $model = $builder->getModel();
                $builder->whereIn($model->getTable().'.'.$model->assignedColumn, self::assignedIds($ids));
            }
        });
    }

    /** Subconsulta con los ids de los barrios asignados a una o varias congregaciones. */
    public static function assignedIds(int|array $congregations)
    {
        return Congregations::pivot('neighborhood')->whereIn('congregation_id', (array) $congregations)->select('model_id');
    }
}
