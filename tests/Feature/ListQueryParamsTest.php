<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/**
 * La app móvil manda `with_trashed=true` (axios serializa el booleano como texto) en todos los listados:
 * ningún /all puede responder 422 por eso.
 */
class ListQueryParamsTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    public function test_lists_accept_the_query_the_mobile_app_sends(): void
    {
        $c = $this->congregation();
        Sanctum::actingAs($this->member('admin', $c));

        foreach (['congregations', 'people', 'groups', 'kingdom_halls'] as $resource) {
            $this->getJson("/api/{$resource}/all?per_page=15&page=1&column=id&dir=asc&with_trashed=true&search=")
                ->assertOk()
                ->assertJsonStructure(['data' => [$resource, 'meta' => ['pagination']]]);
        }
    }
}
