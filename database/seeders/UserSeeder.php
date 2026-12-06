<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Administrador', 'email' => 'admin@territorios.test', 'password' => 'Admin2026*', 'active' => true,
        ]);
        $admin->syncRoles(['admin']);
    }
}
