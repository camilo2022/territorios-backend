<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Salón del reino: el barrio trae ciudad → departamento → país. Puede usarlo más de una congregación. */
class KingdomHall extends Model implements Auditable
{
    use Auditing, SoftDeletes;
    use SortableByRelation;

    protected $fillable = ['name', 'neighborhood_id', 'address', 'latitude', 'longitude', 'notes'];

    protected $auditInclude = ['name', 'neighborhood_id', 'address', 'latitude', 'longitude', 'notes'];

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function congregations(): HasMany
    {
        return $this->hasMany(Congregation::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                                $sq->orWhere('name', 'LIKE', $like);
                $sq->orWhere('address', 'LIKE', $like);
                $sq->orWhereHas('neighborhood', fn ($r) => $r->where('name', 'LIKE', $like));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'name' => 'name',
            'address' => 'address',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
