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

/** Catálogo «Tipo de persona» (tabla subitems). */
class PersonType extends Model implements Auditable
{
    use Auditing, IsCatalog, SoftDeletes;
    use SortableByRelation;

    public const ITEM_NAME = 'Tipo de persona';

    protected $auditInclude = ['item_id', 'name', 'description', 'settings'];

    protected $casts = ['settings' => 'object'];

    /** Tipos de documento válidos para este tipo de persona (muchos a muchos). */
    public function documentTypes(): MorphToMany
    {
        return $this->morphedByMany(DocumentType::class, 'model', 'model_has_subitems', 'subitem_id', 'model_id');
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