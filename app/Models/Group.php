<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCongregation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Grupo de predicación de una congregación, con capitán y subcapitán (personas). */
class Group extends Model implements Auditable
{
    use Auditing, BelongsToCongregation, SoftDeletes;
    use SortableByRelation;

    protected $fillable = ['congregation_id', 'number', 'name', 'captain_id', 'assistant_id'];

    protected $auditInclude = ['congregation_id', 'number', 'name', 'captain_id', 'assistant_id'];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'captain_id');
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'assistant_id');
    }

    /** Miembros, por model_has_people. */
    public function people(): MorphToMany
    {
        return $this->morphToMany(Person::class, 'model', 'model_has_people', 'model_id', 'person_id')->withTimestamps();
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                                $sq->orWhere('name', 'LIKE', $like);
                $sq->orWhere('number', 'LIKE', $like);
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'number' => 'number',
            'name' => 'name',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
