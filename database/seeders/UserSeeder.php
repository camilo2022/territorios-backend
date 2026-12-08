<?php

namespace Database\Seeders;

use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Único usuario del sistema: la persona Camilo Acacio como administrador (todos los permisos)
        $person = Person::withoutGlobalScopes()->where('document', '1004845200')->firstOrFail();
        $admin = User::firstOrCreate(['username' => 'camilo.acacio'], ['person_id' => $person->id, 'password' => 'P4ssw0rd', 'active' => true]);
        $admin->syncRoles(['admin']);
    }
}
