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

/** Catálogo «Tipo de documento» (tabla subitems). */
class DocumentType extends Model implements Auditable
{
    use Auditing, IsCatalog, SoftDeletes;
    use SortableByRelation;

    public const ITEM_NAME = 'Tipo de documento';

    protected $auditInclude = ['item_id', 'name', 'description', 'settings'];

    protected $casts = ['settings' => 'object'];

    /** Tipos de persona a los que aplica (muchos a muchos). */
    public function personTypes(): MorphToMany
    {
        return $this->morphToMany(PersonType::class, 'model', 'model_has_subitems', 'model_id', 'subitem_id');
    }

    /** Acceso singular cuando se usa como uno a uno / uno a muchos. */
    public function personType(): ?PersonType
    {
        return $this->personTypes->first();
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