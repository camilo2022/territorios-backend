<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\Territory;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ModulesAndSubmodulesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/** Los datos de ejemplo cumplen las reglas: territorios de manzanas contiguas de su congregación y Aeropuerto repartido. */
class DemoSeederTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    public function test_demo_data_respects_the_rules_and_isolation(): void
    {
        $this->city('Cúcuta');
        $this->city('Puerto Santander');
        $this->seed([RolesAndPermissionsSeeder::class, ModulesAndSubmodulesSeeder::class, \Database\Seeders\CatalogsSeeder::class, \Database\Seeders\CongregationSeeder::class, UserSeeder::class, DemoSeeder::class]);

        foreach (Territory::all() as $t) {
            $blocks = Block::where('territory_id', $t->id)->get();
            $this->assertTrue($blocks->count() >= 1, "{$t->number} no tiene manzanas");
            $this->assertTrue($blocks->every(fn ($b) => $b->congregation_id === $t->congregation_id));
        }
        $aeropuerto = \App\Models\Neighborhood::where('name', 'Aeropuerto')->first();
        $this->assertSame(2, $aeropuerto->congregations()->count());
        $this->assertGreaterThan(0, Block::where('neighborhood_id', $aeropuerto->id)->whereNull('congregation_id')->count());

        // Metrópolis ve sus manzanas con los tres colores; no ve las de Aeropuerto Norte
        Sanctum::actingAs(User::where('username', 'camilo.acacio')->first());
        $features = collect($this->getJson('/api/blocks/map')->assertOk()->json('data.features'));
        $metro = \App\Models\Congregation::where('name', 'Metrópolis')->first();
        $this->assertSame(Block::where('congregation_id', $metro->id)->whereNotNull('geometry')->count(), $features->count());
        $this->assertEqualsCanonicalizing(['recent', 'stale', 'pending', 'free'], $features->pluck('properties.map_status')->unique()->values()->all());
        $this->getJson('/api/territories/all?per_page=500')->assertJsonPath('data.meta.pagination.total', Territory::where('congregation_id', $metro->id)->count());
        $this->assertGreaterThan(5, $this->getJson('/api/notifications/all')->json('data.meta.pagination.total'));
        $this->getJson('/api/auth/user')->assertJsonPath('data.navegation.0.name', 'Configuración');

        $norte = \App\Models\Congregation::where('name', 'Aeropuerto Norte')->first();
        $this->assertSame(3, Territory::withoutGlobalScopes()->where('congregation_id', $norte->id)->count());
        $this->assertSame(1, User::count());
        $this->assertGreaterThan(0, Notification::where('congregation_id', $metro->id)->where('notification_type_id', NotificationType::where('key', 'territory_worked')->value('id'))->count());
    }
}
