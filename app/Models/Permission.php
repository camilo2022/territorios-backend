<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission implements Auditable
{
    use Auditing;

    protected $fillable = ['name', 'guard_name', 'title', 'description'];

    protected $auditInclude = ['name', 'title', 'description'];

    protected $hidden = ['guard_name'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->guard_name = 'api');
    }

    public function submodule(): HasOne
    {
        return $this->hasOne(Submodule::class);
    }
}
