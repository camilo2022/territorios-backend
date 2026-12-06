<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Module extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['name', 'icon', 'sort_order'];

    protected $auditInclude = ['name', 'icon', 'sort_order'];

    public function submodules(): HasMany
    {
        return $this->hasMany(Submodule::class)->orderBy('sort_order');
    }
}
