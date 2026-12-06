<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreachingRecordBlock extends Model
{
    public $timestamps = false;

    protected $fillable = ['preaching_record_id', 'block_id', 'status', 'note'];

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class)->withTrashed();
    }
}
