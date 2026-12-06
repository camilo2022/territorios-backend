<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ScopedThroughTerritory;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Outing extends Model implements Auditable
{
    use Auditing, ScopedThroughTerritory, SoftDeletes;

    protected $fillable = ['scheduled_at', 'territory_id', 'meeting_point_id', 'captain_id', 'auxiliary_id', 'status', 'notes', 'created_by'];

    protected $auditInclude = ['scheduled_at', 'territory_id', 'meeting_point_id', 'captain_id', 'auxiliary_id', 'status', 'notes'];

    protected $casts = ['scheduled_at' => 'datetime:Y-m-d H:i:s'];

    public function territory(): BelongsTo
    {
        return $this->belongsTo(Territory::class);
    }

    public function meetingPoint(): BelongsTo
    {
        return $this->belongsTo(MeetingPoint::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    public function auxiliary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auxiliary_id');
    }

    public function blocks(): BelongsToMany
    {
        return $this->belongsToMany(Block::class, 'outing_blocks');
    }

    public function record(): HasOne
    {
        return $this->hasOne(PreachingRecord::class);
    }
}
