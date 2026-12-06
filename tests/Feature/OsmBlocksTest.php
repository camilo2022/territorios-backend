<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Congregation;
use App\Models\User;
use App\Models\Neighborhood;
use Tests\Concerns\BuildsTerritories;
use App\Services\Osm\BlockPolygonizer;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Manzanas reales desde OpenStreetMap. Overpass se simula con un recorte real de Cúcuta (barrio Aeropuerto). */
class OsmBlocksTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    private const BBOX = [7.9370, -72.5130, 7.9430, -72.5055];
    private const ENDPOINTS = ['https://a.test/api/interpreter', 'https://b.test/api/interpreter'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.overpass.endpoints' => self::ENDPOINTS, 'services.overpass.cache_days' => 0]);
    }

    private function fixture(): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/overpass_aeropuerto.json')), true);
    }

    private function fakeOverpass(): void
    {
        Http::fake(['*' => Http::response($this->fixture())]);
    }

    /** Barrio Aeropuerto con contorno (el bbox del recorte), asignado a la congregación. */
    private function zone(?Congregation $c = null): Neighborhood
    {
        $c ??= $this->congregation();
        [$s, $w, $n, $e] = self::BBOX;
        $hood = $this->neighborhood('Aeropuerto '.$c->name, ['type' => 'Polygon', 'coordinates' => [[[$w, $s], [$e, $s], [$e, $n], [$w, $n], [$w, $s]]]]);
        $c->neighborhoods()->attach($hood->id);

        return $hood;
    }

    private function manager(Congregation $c): User
    {
        return $this->member('territory_manager', $c);
    }

    public function test_polygonizer_builds_the_real_blocks_of_the_fixture(): void
    {
        $r = (new BlockPolygonizer)->build($this->fixture()['elements'], ['bbox' => self::BBOX, 'inset' => 5.0]);

        $this->assertEqualsWithDelta(129, count($r['blocks']), 3);
        foreach ($r['blocks'] as $b) {
            $this->assertNull(Geo::validate($b['geometry'], ['Polygon']));
            $this->assertTrue(BlockPolygonizer::contains($b['geometry'], $b['center'][0], $b['center'][1]));
            $this->assertGreaterThan(0, $b['area_m2']);
        }
        $this->assertSame(range(1, count($r['blocks'])), array_column($r['blocks'], 'order'));
    }

    public function test_crossing_streets_without_shared_node_are_split(): void
    {
        // Tres calles horizontales y tres verticales (# con un cruce más) que se cruzan SIN compartir nodos y sobresalen
        $lat = 7.94; $lng = -72.51; $d = 0.0009; // ~100 m
        $way = fn (int $id, array $pts) => ['type' => 'way', 'id' => $id, 'tags' => ['highway' => 'residential'],
            'geometry' => array_map(fn ($p) => ['lat' => $p[0], 'lon' => $p[1]], $pts)];
        $elements = [];
        foreach ([0, 1, 2] as $i) {
            $elements[] = $way($i + 1, [[$lat + $i * $d, $lng - 0.0002], [$lat + $i * $d, $lng + 2 * $d + 0.0002]]);
            $elements[] = $way($i + 10, [[$lat - 0.0002, $lng + $i * $d], [$lat + 2 * $d + 0.0002, $lng + $i * $d]]);
        }

        $r = (new BlockPolygonizer)->build($elements, ['inset' => 0]);

        $this->assertCount(4, $r['blocks']);
        $this->assertSame(9, $r['stats']['crossings_noded']);
        foreach ($r['blocks'] as $b) {
            $this->assertEqualsWithDelta(10000, $b['area_m2'], 400);
            $this->assertCount(2, $b['neighbors']);
        }
    }

    public function test_import_is_idempotent_and_deleted_blocks_do_not_come_back(): void
    {
        $this->fakeOverpass();
        $zone = $this->zone();
        $owner = $zone->congregations()->first();
        Sanctum::actingAs($this->manager($owner));

        $first = $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", [])->assertOk()->json('data');
        $this->assertEqualsWithDelta(129, $first['created'], 3);
        $this->assertSame($first['created'], Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->where('source', 'osm')->count());
        $this->assertSame(0, Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->where('congregation_id', '!=', $owner->id)->count());
        $this->assertSame(0, Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->whereNotNull('territory_id')->count());
        $this->assertSame(1, Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->where('code', 'MZ-001')->count());

        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", [])->assertOk()->assertJsonPath('data.created', 0);

        // Una manzana borrada a propósito no resucita
        Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->where('code', 'MZ-005')->first()->delete();
        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", [])->assertOk()->assertJsonPath('data.created', 0);
        $this->assertSame($first['created'] - 1, Block::withoutGlobalScope('congregation')->where('neighborhood_id', $zone->id)->count());
    }

    public function test_preview_does_not_save_and_refs_limit_what_is_saved(): void
    {
        $this->fakeOverpass();
        $zone = $this->zone();
        $owner = $zone->congregations()->first();
        Sanctum::actingAs($this->manager($owner));

        $preview = $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['bbox' => self::BBOX, 'preview' => true])
            ->assertOk()->assertJsonPath('data.attribution', '© OpenStreetMap contributors')->json('data');
        $this->assertSame(0, Block::withoutGlobalScope('congregation')->count());
        $features = $preview['blocks']['features'];
        $this->assertFalse($features[0]['properties']['exists']);

        $refs = array_map(fn ($f) => $f['properties']['ref'], array_slice($features, 0, 3));
        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['bbox' => self::BBOX, 'refs' => $refs])->assertOk()->assertJsonPath('data.created', 3);
        $this->assertEqualsCanonicalizing($refs, Block::withoutGlobalScope('congregation')->pluck('source_ref')->all());
        $this->assertSame(['MZ-001', 'MZ-002', 'MZ-003'], Block::withoutGlobalScope('congregation')->orderBy('code')->pluck('code')->all());

        // En una nueva vista previa esas tres vienen marcadas como existentes
        $again = $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['bbox' => self::BBOX, 'preview' => true])->json('data.blocks.features');
        $this->assertSame(3, collect($again)->where('properties.exists', true)->count());
    }

    public function test_other_congregation_cannot_use_the_neighborhood(): void
    {
        $this->fakeOverpass();
        $zone = $this->zone();
        Sanctum::actingAs($this->manager($this->congregation('Otra')));

        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", [])->assertNotFound();
        $this->assertSame(0, Block::withoutGlobalScope('congregation')->count());
        Http::assertNothingSent();
    }

    public function test_html_with_status_200_falls_back_to_next_endpoint(): void
    {
        Http::fake([
            'a.test/*' => Http::response('<!DOCTYPE html><html><body>Error: runtime error</body></html>', 200, ['Content-Type' => 'text/html']),
            'b.test/*' => Http::response($this->fixture()),
        ]);
        $zone = $this->zone();
        $owner = $zone->congregations()->first();
        Sanctum::actingAs($this->manager($owner));

        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['preview' => true])->assertOk()
            ->assertJsonPath('data.stats.blocks', fn ($n) => $n > 100);
        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'b.test') && str_contains($req['data'], 'way["highway"]'));
    }

    public function test_all_endpoints_failing_and_too_big_area_give_422(): void
    {
        Http::fake(['*' => Http::response(['remark' => 'runtime error: Query timed out', 'elements' => []])]);
        $zone = $this->zone();
        $owner = $zone->congregations()->first();
        Sanctum::actingAs($this->manager($owner));

        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['preview' => true])->assertStatus(422)
            ->assertJsonPath('message', 'OpenStreetMap no respondió, intenta en unos minutos.');
        $this->postJson("/api/neighborhoods/osm_blocks/{$zone->id}", ['bbox' => [7.80, -72.60, 7.95, -72.40], 'preview' => true])->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'demasiado grande'));
    }
}
