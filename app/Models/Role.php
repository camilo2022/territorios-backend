<?php

namespace App\Models;

use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole implements Auditable
{
    use Auditing;

    protected $fillable = ['name', 'guard_name', 'title', 'description'];

    protected $auditInclude = ['name', 'title', 'description'];

    protected $hidden = ['guard_name'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->guard_name = 'api');
    }
}
