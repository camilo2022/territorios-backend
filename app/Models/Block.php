<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCongregation;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Manzana de un barrio. Es de UNA congregación a la vez (congregation_id; null = libre) y está libre
 * (territory_id nulo) o dentro de UN territorio de esa congregación. Cada usuario solo ve las de sus congregaciones.
 */
class Block extends Model implements Auditable
{
    use Auditing, BelongsToCongregation, SoftDeletes, SortableByRelation;

    protected $fillable = ['neighborhood_id', 'congregation_id', 'territory_id', 'code', 'source', 'source_ref', 'geometry', 'center_lat', 'center_lng', 'sort_order', 'buildings_count', 'notes', 'last_worked_at'];

    protected $auditInclude = ['neighborhood_id', 'congregation_id', 'territory_id', 'code', 'sort_order', 'notes', 'last_worked_at'];

    protected $casts = ['geometry' => 'array', 'center_lat' => 'float', 'center_lng' => 'float', 'last_worked_at' => 'date:Y-m-d'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                $sq->orWhere('code', 'LIKE', $like);
                $sq->orWhereHas('neighborhood', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('name', 'LIKE', $like)));
                $sq->orWhereHas('territory', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('number', 'LIKE', $like)));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'code' => 'code',
            'sort_order' => 'sort_order',
            'last_worked_at' => 'last_worked_at',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
