<?php

namespace App\Models\Catalogs;

use App\Models\Concerns\IsCatalog;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Catálogo «Rango» (tabla subitems). */
class Rank extends Model implements Auditable
{
    use Auditing, IsCatalog, SoftDeletes;
    use SortableByRelation;

    public const ITEM_NAME = 'Rango';

    protected $auditInclude = ['item_id', 'name', 'description', 'settings'];

    protected $casts = ['settings' => 'object'];

    /** Asignaciones que puede tener este rango (muchos a muchos por model_has_subitems). */
    public function assignments(): MorphToMany
    {
        return $this->morphedByMany(Assignment::class, 'model', 'model_has_subitems', 'subitem_id', 'model_id');
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $terms = [preg_replace('/\s+/', ' ', $search)];

        return $query->where(function (Builder $q) use ($terms) {
            foreach ($terms as $term) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';

                $q->where(function (Builder $sq) use ($like) {
                    $sq->orWhere('name', 'LIKE', $like)
                        ->orWhere('description', 'LIKE', $like);
                });
            }
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'name' => 'name',
            'description' => 'description',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}