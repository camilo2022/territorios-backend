<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Models\Neighborhood;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa los barrios de Colombia (OpenStreetMap, database/seeders/data/barrios-colombia.json) a `neighborhoods`.
 * Cada barrio entra con su punto central (y el contorno si OSM lo trae como polígono) bajo su ciudad y departamento
 * del catálogo; si la ciudad no existe en el catálogo se crea. Es idempotente: lo que ya existe (ciudad + nombre) se salta.
 */
class ImportColombiaNeighborhoods extends Command
{
    protected $signature = 'barrios:import-colombia {--file= : JSON alterno}';

    protected $description = 'Importa los barrios de Colombia (OpenStreetMap) a la tabla de barrios';

    private function key(?string $s): string
    {
        return Str::of(Str::ascii((string) $s))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();
    }

    public function handle(): int
    {
        $path = $this->option('file') ?: database_path('seeders/data/barrios-colombia.json');
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $country = Country::where('iso2', 'CO')->firstOrFail();

        $departments = Department::where('country_id', $country->id)->get()->keyBy(fn ($d) => $this->key($d->name));
        $now = now();
        $created = $skipped = $newCities = 0;
        $missing = [];

        foreach ($data['departments'] as $dep) {
            $department = $departments[$this->key($dep['name'])] ?? $departments[$this->key(str_replace('Archipiélago de ', '', $dep['name']))] ?? null;
            if (! $department) {
                $missing[] = $dep['name'];
                continue;
            }
            $cities = City::where('department_id', $department->id)->get()->groupBy(fn ($c) => $this->key($c->name));

            foreach ($dep['cities'] as $c) {
                $city = $cities[$this->key($c['name'])][0] ?? null;
                if (! $city) {
                    $city = City::create(['department_id' => $department->id, 'name' => $c['name'], 'latitude' => $c['latitude'] ?? null, 'longitude' => $c['longitude'] ?? null]);
                    $newCities++;
                }
                $existing = Neighborhood::withTrashed()->where('city_id', $city->id)->pluck('name')->map(fn ($n) => $this->key($n))->flip();

                $rows = [];
                foreach ($c['neighborhoods'] as $n) {
                    $k = $this->key($n['name']);
                    if ($k === '' || isset($existing[$k])) {
                        $skipped++;
                        continue;
                    }
                    $existing[$k] = true;
                    $geometry = in_array($n['geometry']['type'] ?? null, ['Polygon', 'MultiPolygon'], true) ? json_encode($n['geometry']) : null;
                    $rows[] = [
                        'city_id' => $city->id, 'name' => mb_substr($n['name'], 0, 150), 'geometry' => $geometry,
                        'center_lat' => $n['latitude'] ?? null, 'center_lng' => $n['longitude'] ?? null,
                        'color' => '#64748b', 'notes' => 'Importado de OpenStreetMap', 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('neighborhoods')->insert($chunk);
                }
                $created += count($rows);
            }
        }

        $this->info("Barrios creados: $created · ya existían o repetidos: $skipped · ciudades nuevas: $newCities");
        if ($missing) {
            $this->warn('Departamentos sin coincidencia: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }
}
