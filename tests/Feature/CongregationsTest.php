<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\Outing;
use App\Models\Territory;
use App\Models\User;
use App\Services\TerritoryBlocks;
use Database\Seeders\ReportsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/** Congregaciones (barrios repartidos por manzana, usuarios), salidas, notificaciones y reportes dinámicos. */
class CongregationsTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    public function test_global_admin_creates_congregation_with_a_valid_city_and_gets_department_and_country(): void
    {
        Sanctum::actingAs($this->member('admin'));
        $city = $this->city();

        $this->postJson('/api/congregations/store', ['name' => 'Nueva', 'code' => 'NUE', 'city_id' => 999999])->assertStatus(422)->assertJsonValidationErrors('city_id');
        $id = $this->postJson('/api/congregations/store', ['name' => 'Nueva', 'code' => 'NUE', 'city_id' => $city->id])->assertCreated()
            ->assertJsonPath('data.congregation.city.department.name', 'Norte de Santander')->assertJsonPath('data.congregation.city.department.country.name', 'Colombia')->json('data.congregation.id');
        $this->assertDatabaseHas('notifications', ['notification_type_id' => NotificationType::where('key', 'congregation_created')->value('id'), 'congregation_id' => $id]);
        $this->postJson('/api/congregations/store', ['name' => 'Nueva', 'code' => 'OTR', 'city_id' => $city->id])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/congregations/store', ['name' => 'Otra', 'code' => 'NUE', 'city_id' => $city->id])->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_a_neighborhood_is_split_by_blocks_between_congregations(): void
    {
        $metro = $this->congregation('Metrópolis');
        $norte = $this->congregation('Norte');
        $hood = $this->neighborhood();
        $ids = $this->blockRow($hood, 6);
        Sanctum::actingAs($this->member('admin'));

        // Metrópolis: solo una parte; Norte: el resto
        $this->postJson("/api/congregations/assign_neighborhood/{$metro->id}", ['neighborhood_id' => $hood->id, 'mode' => 'partial', 'block_ids' => array_slice($ids, 0, 3)])
            ->assertOk()->assertJsonPath('data.congregation.neighborhoods.0.blocks_count', 3)->assertJsonPath('data.congregation.neighborhoods.0.partial', true);
        // "Todo el barrio" ya no se puede: parte es de Metrópolis
        $this->postJson("/api/congregations/assign_neighborhood/{$norte->id}", ['neighborhood_id' => $hood->id, 'mode' => 'all'])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'Metrópolis'));
        // Una manzana de Metrópolis no se puede dar a Norte
        $this->postJson("/api/congregations/assign_neighborhood/{$norte->id}", ['neighborhood_id' => $hood->id, 'mode' => 'partial', 'block_ids' => [$ids[2], $ids[3]]])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'Metrópolis: M-03'));
        $this->postJson("/api/congregations/assign_neighborhood/{$norte->id}", ['neighborhood_id' => $hood->id, 'mode' => 'partial', 'block_ids' => array_slice($ids, 3)])->assertOk();

        $this->assertSame(3, Block::where('congregation_id', $metro->id)->count());
        $this->assertSame(3, Block::where('congregation_id', $norte->id)->count());
        $this->assertSame(2, $hood->congregations()->count());

        // Cada una solo ve su parte del barrio
        Sanctum::actingAs($this->member('territory_manager', $norte));
        $this->getJson('/api/blocks/all?neighborhood_id='.$hood->id)->assertJsonPath('data.meta.pagination.total', 3);
        $this->getJson("/api/neighborhoods/map/{$hood->id}")->assertOk()->assertJsonCount(3, 'data.blocks.features');
    }

    public function test_cannot_release_blocks_used_by_territories(): void
    {
        $c = $this->congregation();
        $hood = $this->neighborhood();
        $ids = $this->blockRow($hood, 3, $c);
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'T-1', 'name' => 'Uno']);
        TerritoryBlocks::sync($t, [$ids[0]]);
        Sanctum::actingAs($this->member('admin'));

        $this->postJson("/api/congregations/assign_neighborhood/{$c->id}", ['neighborhood_id' => $hood->id, 'mode' => 'partial', 'block_ids' => [$ids[1]]])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'T-1'));
        $this->deleteJson("/api/congregations/unassign_neighborhood/{$c->id}?neighborhood_id={$hood->id}")->assertStatus(422);
    }

    public function test_user_form_associates_congregations_and_isolates_users(): void
    {
        $a = $this->congregation('A');
        $b = $this->congregation('B');
        $manager = $this->member('admin', $a);
        Sanctum::actingAs($manager);

        $person = \App\Models\Person::withoutGlobalScopes()->create(['congregation_id' => $a->id, 'first_name' => 'Nuevo', 'last_name' => 'Usuario']);
        $payload = ['person_id' => $person->id, 'username' => 'nuevo', 'password' => 'secret123'];
        $this->postJson('/api/users/store', $payload)->assertStatus(422)->assertJsonValidationErrors('congregation_ids');
        $this->postJson('/api/users/store', $payload + ['congregation_ids' => [$b->id]])->assertStatus(422)->assertJsonValidationErrors('congregation_ids.0');
        $this->postJson('/api/users/store', $payload + ['congregation_ids' => [999]])->assertStatus(422);
        $id = $this->postJson('/api/users/store', $payload + ['congregation_ids' => [$a->id]])->assertCreated()->assertJsonPath('data.user.congregations.0.name', 'A')->json('data.user.id');

        $this->member('captain', $b); // de otra congregación: no se ve
        $this->getJson('/api/users/all')->assertJsonPath('data.meta.pagination.total', 2);
        $this->assertSame([$a->id], User::find($id)->congregations->pluck('id')->all());

        // Un administrador global sí puede asociar varias (o ninguna = global)
        Sanctum::actingAs($this->member('admin'));
        $this->putJson("/api/users/update/{$id}", ['person_id' => $person->id, 'username' => 'nuevo', 'congregation_ids' => [$a->id, $b->id]])->assertOk()->assertJsonCount(2, 'data.user.congregations');
    }

    public function test_outing_requires_territory_and_captain_of_the_same_congregation_and_notifies(): void
    {
        $c = $this->congregation();
        $other = $this->congregation('Otra');
        $hood = $this->neighborhood();
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'T-1', 'name' => 'Uno']);
        TerritoryBlocks::sync($t, $this->blockRow($hood, 2, $c));
        $foreignT = Territory::create(['congregation_id' => $other->id, 'number' => 'X-1', 'name' => 'Ajeno']);
        TerritoryBlocks::sync($foreignT, $this->blockRow($hood, 1, $other, 7.95, -72.50, 'X'));
        $coordinator = $this->member('outing_coordinator', $c);
        $captain = $this->member('captain', $c);
        $outsider = $this->member('captain', $other);
        Sanctum::actingAs($coordinator);
        $when = now()->next('Saturday')->setTime(9, 0)->toDateTimeString();

        $this->postJson('/api/outings/store', ['scheduled_at' => $when, 'territory_id' => $foreignT->id, 'captain_id' => $captain->person_id])->assertStatus(422)->assertJsonValidationErrors('territory_id');
        $this->postJson('/api/outings/store', ['scheduled_at' => $when, 'territory_id' => $t->id, 'captain_id' => $outsider->person_id])->assertStatus(422)->assertJsonValidationErrors('captain_id');
        $id = $this->postJson('/api/outings/store', ['scheduled_at' => $when, 'territory_id' => $t->id, 'captain_id' => $captain->person_id])->assertCreated()->json('data.outing.id');

        $this->getJson('/api/notifications/all')->assertOk()->assertJsonPath('data.notifications.0.type', 'outing_created')
            ->assertJsonPath('data.notifications.0.model_type', 'outing')->assertJsonPath('data.notifications.0.model_id', $id)->assertJsonPath('data.notifications.0.read_at', null);

        // El capitán registra: notificación "territorio trabajado"
        Sanctum::actingAs($captain);
        $this->postJson("/api/outings/record/{$id}", ['performed_on' => now()->toDateString(), 'completed' => true])->assertCreated();
        $n = Notification::where('notification_type_id', NotificationType::where('key', 'territory_worked')->value('id'))->first();
        $this->assertStringContainsString('registró T-1 · completo · 2 manzanas', $n->message);
        $this->assertSame($c->id, $n->congregation_id);

        // La otra congregación no ve estas notificaciones
        Sanctum::actingAs($outsider);
        $this->getJson('/api/notifications/all')->assertJsonPath('data.meta.pagination.total', 0);
    }

    public function test_dynamic_report_of_a_territory_history(): void
    {
        $c = $this->congregation();
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'T-7', 'name' => 'Siete']);
        $ids = $this->blockRow($this->neighborhood(), 3, $c);
        TerritoryBlocks::sync($t, $ids);
        $captain = $this->member('captain', $c);
        $service = app(\App\Services\TerritoryService::class);
        $service->record(['territory_id' => $t->id, 'performed_on' => now()->subDays(30)->toDateString(), 'completed' => false, 'blocks' => [['block_id' => $ids[0], 'status' => 'complete'], ['block_id' => $ids[1], 'status' => 'partial']]], $captain);
        $service->record(['territory_id' => $t->id, 'performed_on' => now()->subDays(2)->toDateString(), 'completed' => true], $captain);
        $this->seed(ReportsSeeder::class);
        Sanctum::actingAs($this->member('outing_coordinator', $c));

        $reports = collect($this->getJson('/api/reports/all')->assertOk()->json('data'));
        $id = $reports->firstWhere('slug', 'territory_history')['id'];
        $this->getJson("/api/reports/find/{$id}")->assertOk()->assertJsonPath('data.filters.territory_id.required', true);

        $this->postJson("/api/reports/{$id}/generate", [])->assertStatus(422); // falta el territorio
        $this->postJson("/api/reports/{$id}/generate", ['fields' => ['nope'], 'filters' => ['territory_id' => $t->id]])->assertStatus(422);
        $res = $this->postJson("/api/reports/{$id}/generate", ['fields' => ['performed_on', 'ago', 'captain', 'complete_blocks', 'partial_blocks'], 'filters' => ['territory_id' => $t->id]])
            ->assertOk()->json('data');
        $this->assertSame(['Fecha', 'Hace cuánto', 'Manzanas completas', 'Manzanas parciales', 'Capitán'], $res['fields']); // orden del reporte
        $this->assertSame('hace 2 días', $res['data'][0]['Hace cuánto']['value']);
        $this->assertSame(3, $res['data'][0]['Manzanas completas']['value']);
        $this->assertSame(1, $res['data'][1]['Manzanas parciales']['value']);
        $this->assertSame(2, $res['pagination']['total']);

        // Un publicador no tiene permiso de reportes
        Sanctum::actingAs($this->member('publisher', $c));
        $this->postJson("/api/reports/{$id}/generate", ['filters' => ['territory_id' => $t->id]])->assertForbidden();
    }
}
