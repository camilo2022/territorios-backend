<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ScopedThroughTerritory;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class PreachingRecord extends Model implements Auditable
{
    use Auditing, ScopedThroughTerritory, SoftDeletes, SortableByRelation;

    protected $fillable = ['client_uuid', 'outing_id', 'territory_id', 'captain_id', 'cycle_id', 'performed_on', 'completed', 'participants', 'duration_minutes', 'observations'];

    protected $auditInclude = ['outing_id', 'territory_id', 'captain_id', 'cycle_id', 'performed_on', 'completed', 'participants', 'duration_minutes', 'observations'];

    protected $casts = ['performed_on' => 'date:Y-m-d', 'completed' => 'boolean'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'captain_id');
    }

    public function outing(): BelongsTo
    {
        return $this->belongsTo(Outing::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PreachingRecordBlock::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                $sq->orWhere('observations', 'LIKE', $like);
                $sq->orWhereHas('territory', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('number', 'LIKE', $like)->orWhere('name', 'LIKE', $like)));
                $sq->orWhereHas('captain', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('first_name', 'LIKE', $like)->orWhere('last_name', 'LIKE', $like)));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'performed_on' => 'performed_on',
            'completed' => 'completed',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
