<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Único usuario del sistema (administrador)
        $admin = User::firstOrCreate(['username' => 'camilo.acacio'], [
            'name' => 'Camilo Acacio', 'email' => 'camilo.acacio@territorios.test', 'password' => 'P4ssw0rd', 'active' => true,
        ]);
        $admin->syncRoles(['admin']);
    }
}
