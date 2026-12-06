<?php

namespace App\Models;

use App\Models\Concerns\AssignedToCongregation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Barrio de una ciudad, con su catálogo de manzanas. Se asigna a una (sola) congregación. */
class Neighborhood extends Model implements Auditable
{
    use AssignedToCongregation, Auditing, SoftDeletes;

    public string $assignedColumn = 'id';

    protected $fillable = ['city_id', 'name', 'geometry', 'center_lat', 'center_lng', 'color', 'notes'];

    protected $auditInclude = ['city_id', 'name', 'color', 'notes'];

    protected $casts = ['geometry' => 'array', 'center_lat' => 'float', 'center_lng' => 'float'];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class);
    }

    public function congregations(): MorphToMany
    {
        return $this->morphToMany(Congregation::class, 'model', 'model_has_congregations')->using(ModelHasCongregation::class)->withPivot('partial')->withTimestamps();
    }

    /** La congregación a la que está asignado (o null). */
    public function congregation(): ?Congregation
    {
        return $this->congregations()->first();
    }
}
