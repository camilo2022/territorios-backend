<?php

namespace Database\Seeders;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\City;
use App\Models\Congregation;
use App\Models\Country;
use App\Models\Department;
use App\Models\KingdomHall;
use App\Models\Neighborhood;
use App\Models\Person;
use Illuminate\Database\Seeder;

/**
 * Base mínima (sirve en producción): el salón del reino de Aeropuerto, la congregación Metrópolis y la persona
 * Camilo Acacio con sus datos. Su usuario lo crea UserSeeder. Se puede correr varias veces sin duplicar.
 */
class CongregationSeeder extends Seeder
{
    public function run(): void
    {
        $colombia = Country::where('iso2', 'CO')->firstOrFail();
        $nds = Department::where('country_id', $colombia->id)->where('name', 'Norte de Santander')->firstOrFail();
        $cucuta = City::where('department_id', $nds->id)->where('name', 'Cúcuta')->firstOrFail();

        $aeropuerto = Neighborhood::firstOrCreate(['city_id' => $cucuta->id, 'name' => 'Aeropuerto']);
        $panamericano = Neighborhood::firstOrCreate(['city_id' => $cucuta->id, 'name' => 'Panamericano']);

        $hall = KingdomHall::firstOrCreate(['name' => 'Salón del Reino Metrópolis'], ['neighborhood_id' => $aeropuerto->id, 'address' => 'CLL 14 4-41']);

        // Entre semana: miércoles 6:30; fin de semana: sábado 6:45 (horas de la tarde)
        $metropolis = Congregation::firstOrCreate(['name' => 'Metrópolis'], [
            'code' => 'MET', 'city_id' => $cucuta->id, 'kingdom_hall_id' => $hall->id,
            'weekday_meeting_day' => 3, 'weekday_meeting_time' => '18:30', 'weekend_meeting_day' => 6, 'weekend_meeting_time' => '18:45',
        ]);

        $person = Person::withoutGlobalScopes()->firstOrCreate(['document' => '1004845200'], [
            'congregation_id' => $metropolis->id,
            'person_type_id' => PersonType::where('name', 'Natural')->value('id'),
            'document_type_id' => DocumentType::where('name', 'Cédula de ciudadanía')->value('id'),
            'first_name' => 'Camilo', 'middle_name' => 'Andrés', 'last_name' => 'Acacio', 'second_last_name' => 'Gutiérrez',
            'gender_id' => Gender::where('name', 'Masculino')->value('id'),
            'marital_status_id' => MaritalStatus::where('name', 'Casado')->value('id'),
            'rank_id' => Rank::where('name', 'Publicador')->value('id'),
            'birth_date' => '2003-07-26', 'baptism_date' => '2015-06-13',
            'email' => 'camiloacacio16@gmail.com', 'dialing_country_id' => $colombia->id, 'phone' => '3222759176', 'nationality_id' => $colombia->id,
            'birth_location_type' => 'city', 'birth_location_id' => $cucuta->id,
            'residence_location_type' => 'city', 'residence_location_id' => $cucuta->id,
            'residence_neighborhood_id' => $panamericano->id, 'address' => 'CLL 12 8-04',
        ]);
        // Sin cargo ni función por ahora
        $person->assignments()->syncWithoutDetaching(Assignment::where('name', 'No aplica')->pluck('id')->all());
    }
}
