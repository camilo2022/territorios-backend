<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToCongregation;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Territory extends Model implements Auditable
{
    use Auditing, BelongsToCongregation, SoftDeletes, SortableByRelation;

    protected $fillable = ['congregation_id', 'neighborhood_id', 'number', 'name', 'color', 'geometry', 'center_lat', 'center_lng', 'status', 'last_worked_at', 'last_completed_at', 'notes'];

    protected $auditInclude = ['congregation_id', 'neighborhood_id', 'number', 'name', 'color', 'status', 'last_worked_at', 'last_completed_at', 'notes']; // la geometría no se audita: es muy grande

    protected $casts = ['geometry' => 'array', 'center_lat' => 'float', 'center_lng' => 'float', 'last_worked_at' => 'date:Y-m-d', 'last_completed_at' => 'date:Y-m-d'];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    /** Barrio principal (el de la mayoría de sus manzanas). */
    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class)->orderBy('sort_order')->orderBy('code');
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(TerritoryCycle::class);
    }

    public function openCycle(): ?TerritoryCycle
    {
        return $this->cycles()->whereNull('ended_at')->latest('id')->first();
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                $sq->orWhere('number', 'LIKE', $like);
                $sq->orWhere('name', 'LIKE', $like);
                $sq->orWhereHas('neighborhood', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('name', 'LIKE', $like)));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'number' => 'number',
            'name' => 'name',
            'status' => 'status',
            'last_worked_at' => 'last_worked_at',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
