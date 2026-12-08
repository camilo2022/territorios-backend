<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([LocationsSeeder::class, RolesAndPermissionsSeeder::class, NotificationTypesSeeder::class, ModulesAndSubmodulesSeeder::class, ReportsSeeder::class, CatalogsSeeder::class, CongregationSeeder::class, UserSeeder::class]);

        // Datos de ejemplo solo en local: php artisan db:seed --class=DemoSeeder
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
