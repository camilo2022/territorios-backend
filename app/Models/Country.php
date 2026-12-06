<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Country extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['name', 'iso3', 'iso2', 'numeric_code', 'phone_code', 'currency', 'currency_name', 'currency_symbol', 'tld', 'native', 'nationality', 'latitude', 'longitude', 'emoji', 'emoji_u'];

    protected $auditInclude = ['name', 'iso2', 'iso3', 'phone_code', 'currency'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }
}
