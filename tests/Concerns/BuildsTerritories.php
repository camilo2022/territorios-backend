<?php

namespace Tests\Concerns;

use App\Models\Block;
use App\Models\City;
use App\Models\Congregation;
use App\Models\Country;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

/** Ayudas para armar congregaciones, barrios, manzanas (cuadradas y contiguas) y usuarios en las pruebas. */
trait BuildsTerritories
{
    protected function city(string $name = 'Cúcuta'): City
    {
        $country = Country::firstOrCreate(['name' => 'Colombia'], ['iso2' => 'CO']);
        $dep = Department::firstOrCreate(['country_id' => $country->id, 'name' => 'Norte de Santander']);

        return City::firstOrCreate(['department_id' => $dep->id, 'name' => $name]);
    }

    protected function congregation(string $name = 'Metrópolis'): Congregation
    {
        return Congregation::firstOrCreate(['name' => $name], ['city_id' => $this->city()->id, 'code' => strtoupper(substr($name, 0, 3)).'-'.uniqid()]);
    }

    /** Usuario con un rol y (opcional) asociado a una o varias congregaciones. */
    protected function member(string $role, Congregation ...$congregations): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $base = $congregations[0] ?? $this->congregation('Base');
        $person = Person::withoutGlobalScopes()->create(['congregation_id' => $base->id, 'first_name' => ucfirst($role), 'last_name' => uniqid()]);
        $u = User::create(['person_id' => $person->id, 'username' => $role.'_'.uniqid(), 'password' => 'secret123', 'active' => true]);
        $u->assignRole($role);
        $u->congregations()->sync(array_map(fn ($c) => $c->id, $congregations));

        return $u;
    }

    protected function neighborhood(string $name = 'Aeropuerto', ?array $geometry = null): Neighborhood
    {
        return Neighborhood::create(['city_id' => $this->city()->id, 'name' => $name, 'geometry' => $geometry]);
    }

    /**
     * Fila de $n manzanas cuadradas de ~90 m separadas por calles de ~12 m (vecinas entre sí), dueñas de $owner.
     *
     * @return array<int> ids
     */
    protected function blockRow(Neighborhood $hood, int $n, ?Congregation $owner = null, float $lat = 7.94, float $lng = -72.51, string $prefix = 'M'): array
    {
        $ids = [];
        $size = 0.0008; $gap = 0.0001;
        for ($i = 0; $i < $n; $i++) {
            $w = $lng + $i * ($size + $gap);
            $ring = [[$w, $lat], [$w + $size, $lat], [$w + $size, $lat + $size], [$w, $lat + $size], [$w, $lat]];
            $ids[] = Block::withoutGlobalScopes()->create([
                'neighborhood_id' => $hood->id, 'congregation_id' => $owner?->id, 'code' => sprintf('%s-%02d', $prefix, $i + 1),
                'geometry' => ['type' => 'Polygon', 'coordinates' => [$ring]], 'center_lat' => $lat + $size / 2, 'center_lng' => $w + $size / 2,
            ])->id;
        }
        if ($owner && ! $owner->neighborhoods()->where('neighborhoods.id', $hood->id)->exists()) {
            $owner->neighborhoods()->attach($hood->id, ['partial' => false]);
        }

        return $ids;
    }
}
