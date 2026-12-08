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
        Relation::morphMap([
            'user' => User::class, 'congregation' => \App\Models\Congregation::class, 'territory' => \App\Models\Territory::class, 'outing' => \App\Models\Outing::class, 'neighborhood' => Neighborhood::class, 'person' => \App\Models\Person::class, 'group' => \App\Models\Group::class,
            'country' => \App\Models\Country::class, 'department' => \App\Models\Department::class, 'city' => \App\Models\City::class,
            'rank' => \App\Models\Catalogs\Rank::class, 'assignment' => \App\Models\Catalogs\Assignment::class,
            'person_type' => \App\Models\Catalogs\PersonType::class, 'document_type' => \App\Models\Catalogs\DocumentType::class,
        ]);
    }
}
