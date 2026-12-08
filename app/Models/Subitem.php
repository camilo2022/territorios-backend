<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Fila cruda de `subitems` (sin filtrar por catálogo). Los catálogos concretos están en App\Models\Catalogs. */
class Subitem extends Model
{
    use SoftDeletes;

    protected $fillable = ['item_id', 'name', 'description', 'settings'];

    protected $casts = ['settings' => 'object'];
}
