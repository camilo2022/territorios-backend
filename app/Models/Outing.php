<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ScopedThroughTerritory;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Outing extends Model implements Auditable
{
    use Auditing, ScopedThroughTerritory, SoftDeletes, SortableByRelation;

    protected $fillable = ['scheduled_at', 'territory_id', 'captain_id', 'auxiliary_id', 'host_person_id', 'status', 'notes', 'created_by'];

    protected $auditInclude = ['scheduled_at', 'territory_id', 'captain_id', 'auxiliary_id', 'host_person_id', 'status', 'notes'];

    protected $casts = ['scheduled_at' => 'datetime:Y-m-d H:i:s'];

    /** Avisos de la salida (campo calculado `warnings`): el territorio se trabajó hace pocos días. */
    public function getWarningsAttribute(): array
    {
        $warnings = [];
        $last = $this->territory?->last_worked_at;
        if ($this->status === 'scheduled' && $last) {
            $days = (int) $last->copy()->startOfDay()->diffInDays($this->scheduled_at->copy()->startOfDay(), false);
            if ($days >= 0 && $days < (int) Setting::get('warn_recent_days')) {
                $warnings[] = "El territorio se trabajó hace {$days} día(s) ({$last->toDateString()}).";
            }
        }

        return $warnings;
    }

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'captain_id');
    }

    public function auxiliary(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'auxiliary_id');
    }

    /** Hermano en cuya casa es la salida (su dirección y ubicación son el lugar). */
    public function host(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'host_person_id');
    }

    public function blocks(): BelongsToMany
    {
        return $this->belongsToMany(Block::class, 'outing_blocks');
    }

    public function record(): HasOne
    {
        return $this->hasOne(PreachingRecord::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                $sq->orWhere('notes', 'LIKE', $like);
                $sq->orWhereHas('territory', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('number', 'LIKE', $like)->orWhere('name', 'LIKE', $like)));
                $sq->orWhereHas('captain', fn (Builder $r) => $r->where(fn (Builder $w) => $w->orWhere('first_name', 'LIKE', $like)->orWhere('last_name', 'LIKE', $like)));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'scheduled_at' => 'scheduled_at',
            'status' => 'status',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
