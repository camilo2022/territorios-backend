<?php

namespace Database\Seeders;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\Item;
use App\Models\Subitem;
use Illuminate\Database\Seeder;

/** Catálogos (items y subitems) y sus relaciones de muchos a muchos por model_has_subitems. */
class CatalogsSeeder extends Seeder
{
    public function run(): void
    {
        $catalogs = [
            'Sexo' => ['Masculino', 'Femenino'],
            'Estado civil' => ['Soltero', 'Casado', 'Unión libre', 'Viudo', 'Divorciado'],
            'Rango' => ['Anciano', 'Siervo ministerial', 'Publicador'],
            'Asignación' => ['No aplica'],
            'Tipo de persona' => ['Natural', 'Jurídica'],
            'Tipo de documento' => ['Cédula de ciudadanía', 'Tarjeta de identidad', 'Cédula de extranjería', 'Pasaporte', 'Registro civil', 'NIT'],
            'Parentesco' => ['Esposo(a)', 'Hijo(a)', 'Padre', 'Madre', 'Otro'],
        ];
        foreach ($catalogs as $name => $values) {
            $item = Item::firstOrCreate(['name' => $name], ['description' => "Catálogo de $name"]);
            foreach ($values as $value) {
                Subitem::firstOrCreate(['item_id' => $item->id, 'name' => $value]);
            }
        }

        // Tipo de persona ↔ Tipo de documento (muchos a muchos)
        $docs = fn (array $names) => DocumentType::whereIn('name', $names)->pluck('id')->all();
        PersonType::where('name', 'Natural')->first()->documentTypes()
            ->syncWithoutDetaching($docs(['Cédula de ciudadanía', 'Tarjeta de identidad', 'Cédula de extranjería', 'Pasaporte', 'Registro civil']));
        PersonType::where('name', 'Jurídica')->first()->documentTypes()->syncWithoutDetaching($docs(['NIT']));

        // Rango ↔ Asignación: "No aplica" sirve para todos los rangos (las asignaciones reales se definen después)
        $noAplica = Assignment::where('name', 'No aplica')->first();
        $noAplica->ranks()->syncWithoutDetaching(Rank::pluck('id')->all());
    }
}
