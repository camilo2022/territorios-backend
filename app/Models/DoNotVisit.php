<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ScopedThroughTerritory;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class DoNotVisit extends Model implements Auditable
{
    use Auditing, ScopedThroughTerritory, SoftDeletes;

    protected $table = 'do_not_visit';

    protected $fillable = ['territory_id', 'block_id', 'address', 'reason', 'noted_on', 'active'];

    protected $auditInclude = ['territory_id', 'block_id', 'address', 'reason', 'noted_on', 'active'];

    protected $casts = ['noted_on' => 'date:Y-m-d', 'active' => 'boolean'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }
}
