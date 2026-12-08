<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Congregación: está en una ciudad (de ahí salen su departamento y país); tiene usuarios y barrios asignados. */
class Congregation extends Model implements Auditable
{
    use Auditing, SoftDeletes;
    use SortableByRelation;

    protected $fillable = ['code', 'name', 'city_id', 'kingdom_hall_id', 'weekday_meeting_day', 'weekday_meeting_time', 'weekend_meeting_day', 'weekend_meeting_time'];

    protected $auditInclude = ['code', 'name', 'city_id', 'kingdom_hall_id', 'weekday_meeting_day', 'weekday_meeting_time', 'weekend_meeting_day', 'weekend_meeting_time'];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Barrios asignados (su "territorio asignado"), por model_has_congregations. */
    public function neighborhoods(): MorphToMany
    {
        return $this->morphedByMany(Neighborhood::class, 'model', 'model_has_congregations')->using(ModelHasCongregation::class)->withPivot('partial')->withTimestamps();
    }

    /** Usuarios asociados, por model_has_congregations. */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'model', 'model_has_congregations')->using(ModelHasCongregation::class)->withPivot('partial')->withTimestamps();
    }

    public function kingdomHall(): BelongsTo
    {
        return $this->belongsTo(KingdomHall::class);
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function territories(): HasMany
    {
        return $this->hasMany(Territory::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                                $sq->orWhere('code', 'LIKE', $like);
                $sq->orWhere('name', 'LIKE', $like);
                $sq->orWhereHas('city', fn ($r) => $r->where('name', 'LIKE', $like));
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'code' => 'code',
            'name' => 'name',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
