<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Reporte dinámico: su `settings` dice de qué modelo sale, qué columnas y qué filtros ofrece (ver App\Services\ReportEngine). */
class Report extends Model implements Auditable
{
    use Auditing, SoftDeletes;

    protected $fillable = ['slug', 'name', 'description', 'icon', 'permission', 'settings', 'sort_order'];

    protected $auditInclude = ['slug', 'name', 'description', 'permission', 'settings'];

    protected $casts = ['settings' => 'array'];
}
