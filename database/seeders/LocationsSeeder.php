<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * País → Departamento → Ciudad con el mismo catálogo que usa revent-backend (public/json/countries, departaments y
 * cities: dataset abierto «countries-states-cities»): 250 países con bandera (emoji), moneda e indicativo; 5.140
 * departamentos y 151.861 ciudades con coordenadas. Se guardó compacto en database/seeders/data/ (arreglos por fila)
 * y se inserta por lotes, con los mismos ids del catálogo, solo si las tablas están vacías.
 */
class LocationsSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('countries')->exists()) {
            return;
        }
        ini_set('memory_limit', '1G');
        $load = fn (string $file) => json_decode(file_get_contents(database_path("seeders/data/$file")), true, 512, JSON_THROW_ON_ERROR);
        $now = now();
        $insert = function (string $table, array $rows, array $columns) use ($now) {
            foreach (array_chunk($rows, 2000) as $chunk) {
                DB::table($table)->insert(array_map(function ($r) use ($columns, $now) {
                    $row = array_combine($columns, $r);
                    foreach ($row as $k => $v) {
                        $row[$k] = $v === '' ? null : $v;
                    }

                    return $row + ['created_at' => $now, 'updated_at' => $now];
                }, $chunk));
            }
        };

        DB::transaction(function () use ($insert, $load) {
            $insert('countries', $load('countries.json'), ['id', 'name', 'iso3', 'iso2', 'numeric_code', 'phone_code', 'currency', 'currency_name', 'currency_symbol', 'tld', 'native', 'nationality', 'latitude', 'longitude', 'emoji', 'emoji_u']);
            $insert('departments', $load('departments.json'), ['id', 'country_id', 'name', 'state_code', 'type', 'latitude', 'longitude']);
            $insert('cities', $load('cities.json'), ['id', 'department_id', 'name', 'latitude', 'longitude']);
        });
    }
}
