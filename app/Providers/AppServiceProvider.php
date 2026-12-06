<?php

namespace App\Providers;

use App\Models\Neighborhood;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Alias de model_type en model_has_congregations (y en las demás relaciones polimórficas de estos modelos)
        Relation::morphMap(['user' => User::class, 'neighborhood' => Neighborhood::class]);
    }
}
