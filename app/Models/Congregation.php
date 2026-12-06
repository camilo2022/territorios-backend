<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Congregación: está en una ciudad (de ahí salen su departamento y país); tiene usuarios y barrios asignados. */
class Congregation extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['name', 'city_id'];

    protected $auditInclude = ['name', 'city_id'];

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

    public function territories(): HasMany
    {
        return $this->hasMany(Territory::class);
    }
}
