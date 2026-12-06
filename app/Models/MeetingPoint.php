<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToCongregation;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class MeetingPoint extends Model implements Auditable
{
    use Auditing, BelongsToCongregation, SoftDeletes;

    protected $fillable = ['congregation_id', 'name', 'address', 'location', 'latitude', 'longitude', 'notes'];

    protected $auditInclude = ['name', 'address', 'location', 'latitude', 'longitude', 'notes'];

    protected $casts = ['location' => 'array', 'latitude' => 'float', 'longitude' => 'float'];
}
