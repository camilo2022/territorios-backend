<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Catálogo genérico (Estado civil, Sexo, Rango, Asignación…). Sus valores están en `subitems`. */
class Item extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'description', 'settings'];

    protected $casts = ['settings' => 'object'];

    public function subitems(): HasMany
    {
        return $this->hasMany(Subitem::class);
    }
}
