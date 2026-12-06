<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Submodule extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['name', 'url', 'icon', 'sort_order', 'module_id', 'permission_id'];

    protected $auditInclude = ['name', 'url', 'icon', 'sort_order', 'module_id', 'permission_id'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
