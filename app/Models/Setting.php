<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Setting extends Model implements Auditable
{
    use Auditing;

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];
    protected $auditInclude = ['key', 'value'];
    protected $casts = ['value' => 'json'];

    public const DEFAULTS = [
        'partial_block_weight' => 0.5, // cuánto vale una manzana parcial en el avance (0 = queda pendiente hasta completarse)
        'stale_days' => 60,            // días sin trabajar para pasar de verde a amarillo
        'warn_recent_days' => 14,      // advertir al programar si el territorio se trabajó hace menos de estos días
    ];

    public static function get(string $key): mixed
    {
        return static::find($key)?->value ?? static::DEFAULTS[$key] ?? null;
    }

    public static function all_values(): array
    {
        return static::pluck('value', 'key')->all() + static::DEFAULTS;
    }
}
