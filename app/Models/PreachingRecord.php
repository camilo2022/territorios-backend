<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ScopedThroughTerritory;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class PreachingRecord extends Model implements Auditable
{
    use Auditing, ScopedThroughTerritory, SoftDeletes;

    protected $fillable = ['client_uuid', 'outing_id', 'territory_id', 'captain_id', 'cycle_id', 'performed_on', 'completed', 'participants', 'duration_minutes', 'observations'];

    protected $auditInclude = ['outing_id', 'territory_id', 'captain_id', 'cycle_id', 'performed_on', 'completed', 'participants', 'duration_minutes', 'observations'];

    protected $casts = ['performed_on' => 'date:Y-m-d', 'completed' => 'boolean'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    public function outing(): BelongsTo
    {
        return $this->belongsTo(Outing::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PreachingRecordBlock::class);
    }
}
