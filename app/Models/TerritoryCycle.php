<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class TerritoryCycle extends Model implements Auditable
{
    use Auditing;

    protected $fillable = ['territory_id', 'started_at', 'ended_at'];

    protected $casts = ['started_at' => 'date:Y-m-d', 'ended_at' => 'date:Y-m-d'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }
}
