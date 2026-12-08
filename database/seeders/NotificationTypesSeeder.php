<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\NotificationType;
use Illuminate\Database\Seeder;

/** Un tipo de notificación por cada llave de Notification::TYPES (sin destinatarios definidos = le llega a todos). Se puede repetir sin duplicar. */
class NotificationTypesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Notification::TYPES as $key => [$name]) {
            NotificationType::firstOrCreate(['key' => $key], ['name' => $name, 'description' => $name]);
        }
    }
}
