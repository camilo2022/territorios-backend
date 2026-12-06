<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Territory;
use App\Services\TerritoryBlocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

class TerritoryFlowTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    private function territoryWithBlocks(int $n): Territory
    {
        $c = $this->congregation();
        $ids = $this->blockRow($this->neighborhood(), $n, $c);
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'T-1', 'name' => 'Prueba']);
        TerritoryBlocks::sync($t, $ids);

        return $t->fresh();
    }

    public function test_partial_records_accumulate_and_close_the_cycle(): void
    {
        $t = $this->territoryWithBlocks(4);
        Sanctum::actingAs($this->member('captain', $t->congregation));
        $ids = $t->blocks()->pluck('id');

        $this->postJson('/api/records/store', [
            'territory_id' => $t->id, 'performed_on' => now()->toDateString(), 'completed' => false,
            'blocks' => [['block_id' => $ids[0], 'status' => 'complete'], ['block_id' => $ids[1], 'status' => 'partial']],
        ])->assertCreated();

        $this->getJson("/api/territories/find/{$t->id}")->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.complete_blocks', 1)->assertJsonPath('data.progress', 38); // (1 + 0,5) / 4

        // La parcial se completa y se hacen las demás: el ciclo se cierra y el avance vuelve a cero
        $this->postJson('/api/records/store', [
            'territory_id' => $t->id, 'performed_on' => now()->toDateString(), 'completed' => false,
            'blocks' => collect($ids)->slice(1)->map(fn ($id) => ['block_id' => $id, 'status' => 'complete'])->values()->all(),
        ])->assertCreated();

        $this->getJson("/api/territories/find/{$t->id}")->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress', 0)->assertJsonPath('data.last_completed_at', now()->toDateString());
        $this->assertNotNull($t->cycles()->first()->ended_at);
    }

    public function test_offline_retry_with_same_uuid_does_not_duplicate(): void
    {
        $t = $this->territoryWithBlocks(2);
        Sanctum::actingAs($this->member('captain', $t->congregation));
        $payload = ['client_uuid' => '6f1c1a70-0000-4000-8000-000000000001', 'territory_id' => $t->id, 'performed_on' => now()->toDateString(), 'completed' => true];

        $this->postJson('/api/records/store', $payload)->assertCreated();
        $this->postJson('/api/records/store', $payload)->assertCreated();

        $this->assertDatabaseCount('preaching_records', 1);
    }

    public function test_permissions_are_enforced(): void
    {
        Sanctum::actingAs($this->member('publisher', $this->congregation()));

        $this->getJson('/api/territories/all')->assertOk();
        $this->postJson('/api/territories/store', ['number' => 'T-9', 'name' => 'x'])->assertForbidden();
        $this->getJson('/api/users/all')->assertForbidden();
    }

    public function test_territory_has_one_to_five_contiguous_blocks_of_its_congregation(): void
    {
        $c = $this->congregation();
        $other = $this->congregation('Otra');
        $hood = $this->neighborhood();
        $ids = $this->blockRow($hood, 7, $c);
        $far = $this->blockRow($hood, 1, $c, 7.95, -72.50, 'L');      // lejos: no es vecina
        $foreign = $this->blockRow($hood, 1, $other, 7.9409, -72.51, 'O'); // de otra congregación
        Sanctum::actingAs($this->member('territory_manager', $c));

        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Seis', 'block_ids' => array_slice($ids, 0, 6)])
            ->assertStatus(422)->assertJsonValidationErrors('block_ids');
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Vacío', 'block_ids' => []])->assertStatus(422);
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Color', 'color' => 'rojo', 'block_ids' => [$ids[0]]])
            ->assertStatus(422)->assertJsonPath('errors.color.0', fn ($m) => str_contains($m, '#RRGGBB'));
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Salteado', 'block_ids' => [$ids[0], $far[0]]])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'contiguas'));
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Ajena', 'block_ids' => [$ids[0], $foreign[0]]])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'Otra'));

        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Cinco', 'block_ids' => array_slice($ids, 0, 5)])
            ->assertCreated()->assertJsonPath('data.total_blocks', 5)->assertJsonPath('data.neighborhood.name', 'Aeropuerto');
        $this->assertSame($c->id, Territory::first()->congregation_id);
        $this->assertNotNull(Territory::first()->geometry);
    }

    public function test_a_block_can_only_belong_to_one_territory(): void
    {
        $c = $this->congregation();
        $ids = $this->blockRow($this->neighborhood(), 4, $c);
        Sanctum::actingAs($this->member('territory_manager', $c));

        $this->postJson('/api/territories/store', ['number' => 'A', 'name' => 'A', 'block_ids' => array_slice($ids, 0, 3)])->assertCreated();
        $this->postJson('/api/territories/store', ['number' => 'B', 'name' => 'B', 'block_ids' => [$ids[2], $ids[3]]])
            ->assertStatus(422)->assertJsonPath('errors.block_ids.0', fn ($m) => str_contains($m, 'M-03') && str_contains($m, 'ya está en A'));
        $this->postJson('/api/territories/store', ['number' => 'B', 'name' => 'B', 'block_ids' => [$ids[3]]])->assertCreated();
        $this->putJson('/api/territories/blocks/'.Territory::where('number', 'A')->value('id'), ['block_ids' => [$ids[0], $ids[3]]])->assertStatus(422);

        $this->assertSame(3, Block::withoutGlobalScopes()->where('territory_id', Territory::where('number', 'A')->value('id'))->count());
    }

    public function test_each_congregation_only_sees_its_own_area(): void
    {
        $mine = $this->congregation('Mía');
        $other = $this->congregation('Otra');
        $hood = $this->neighborhood();
        $myBlocks = $this->blockRow($hood, 2, $mine);
        $theirs = $this->blockRow($hood, 2, $other, 7.942, -72.51, 'X'); // mismo barrio repartido entre las dos
        $t = Territory::create(['congregation_id' => $other->id, 'number' => 'X-1', 'name' => 'Ajeno']);
        TerritoryBlocks::sync($t, $theirs);
        Sanctum::actingAs($this->member('territory_manager', $mine));

        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'Mío', 'block_ids' => $myBlocks])->assertCreated();
        $this->getJson('/api/territories/all')->assertJsonPath('data.total', 1);
        $this->getJson("/api/territories/find/{$t->id}")->assertNotFound();
        $this->getJson('/api/blocks/map')->assertOk()->assertJsonCount(2, 'data.features');
        $this->postJson('/api/territories/store', ['number' => 'T-9', 'name' => 'Intruso', 'congregation_id' => $other->id, 'block_ids' => [$theirs[0]]])->assertStatus(422);
    }

    public function test_user_with_several_congregations_chooses_the_active_one(): void
    {
        $a = $this->congregation('A');
        $b = $this->congregation('B');
        $c = $this->congregation('C');
        $hood = $this->neighborhood();
        $blocksA = $this->blockRow($hood, 2, $a);
        $blocksB = $this->blockRow($hood, 2, $b, 7.942, -72.51, 'B');
        $blocksC = $this->blockRow($hood, 1, $c, 7.944, -72.51, 'C');
        Sanctum::actingAs($this->member('territory_manager', $a, $b));

        // Sin congregation_id va a la primera; con otra suya, a esa; con una ajena, error
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'A', 'block_ids' => $blocksA])->assertCreated()->assertJsonPath('data.congregation_id', $a->id);
        $this->postJson('/api/territories/store', ['number' => 'T-1', 'name' => 'B', 'congregation_id' => $b->id, 'block_ids' => $blocksB])->assertCreated()->assertJsonPath('data.congregation_id', $b->id);
        $this->postJson('/api/territories/store', ['number' => 'T-2', 'name' => 'C', 'congregation_id' => $c->id, 'block_ids' => $blocksC])->assertStatus(422);

        $this->getJson('/api/territories/all')->assertJsonPath('data.total', 2);
        $this->getJson('/api/blocks/map?congregation_id='.$b->id)->assertJsonCount(2, 'data.features');
        $this->getJson('/api/blocks/map?congregation_id='.$c->id)->assertStatus(422);
        $this->getJson('/api/auth/user')->assertJsonCount(2, 'data.congregations')->assertJsonPath('data.is_global', false);
    }
}
