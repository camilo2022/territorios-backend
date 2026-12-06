<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Department extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['country_id', 'name', 'state_code', 'type', 'latitude', 'longitude'];

    protected $auditInclude = ['country_id', 'name', 'state_code', 'type'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
