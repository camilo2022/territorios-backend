<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * Pivote polimórfico `model_has_congregations`: asocia a una congregación usuarios (model_type 'user') y barrios
 * (model_type 'neighborhood'). Los alias vienen del morph map (AppServiceProvider).
 */
class ModelHasCongregation extends MorphPivot
{
    protected $table = 'model_has_congregations';

    public $incrementing = true;

    protected $fillable = ['congregation_id', 'model_type', 'model_id', 'partial'];

    protected $casts = ['partial' => 'boolean'];
}
