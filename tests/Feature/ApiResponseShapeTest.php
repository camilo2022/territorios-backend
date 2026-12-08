<?php

namespace Tests\Feature;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Rank;
use Database\Seeders\CatalogsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/**
 * Forma de las respuestas (como kanri): un registro con clave singular, una lista con clave plural + meta.pagination
 * y has_audits; catálogos con su propio prefijo de rutas.
 */
class ApiResponseShapeTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    private const PAGINATION = ['total', 'count', 'per_page', 'current_page', 'total_pages'];

    public function test_catalog_has_its_own_routes_with_resource_and_collection_shape(): void
    {
        $this->seed(CatalogsSeeder::class);
        Sanctum::actingAs($this->member('admin'));

        $id = $this->postJson('/api/genders/store', ['name' => 'Otro', 'description' => 'Sin especificar'])->assertCreated()
            ->assertJsonPath('data.gender.name', 'Otro')->assertJsonPath('data.gender.deleted_at', null)
            ->assertJsonStructure(['data' => ['gender' => ['id', 'item_id', 'name', 'description', 'settings', 'created_at', 'updated_at', 'deleted_at']], 'message', 'error'])
            ->json('data.gender.id');
        $this->postJson('/api/genders/store', ['name' => 'Otro'])->assertStatus(422)->assertJsonValidationErrors('name');

        $list = $this->getJson('/api/genders/all?search=Otr&column=name&dir=asc')->assertOk()
            ->assertJsonStructure(['data' => ['genders' => [['id', 'has_audits', 'item_id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at']], 'meta' => ['pagination' => self::PAGINATION]]]);
        $this->assertSame(['Otro'], collect($list->json('data.genders'))->pluck('name')->all());

        $this->putJson("/api/genders/update/{$id}", ['name' => 'Otro valor'])->assertOk()->assertJsonPath('data.gender.name', 'Otro valor');
        $this->getJson("/api/genders/find/{$id}")->assertOk()->assertJsonPath('data.gender.id', $id);
        $this->getJson("/api/genders/audit/{$id}")->assertOk()->assertJsonStructure(['data' => ['audits', 'meta' => ['pagination' => self::PAGINATION]]]);

        $this->deleteJson("/api/genders/delete/{$id}")->assertOk()->assertJsonPath('data.gender.deleted_at', fn ($d) => $d !== null);
        $this->assertSoftDeleted('subitems', ['id' => $id]);
        $this->assertSame(0, collect($this->getJson('/api/genders/all?search=Otro valor')->json('data.genders'))->count());
        $this->assertSame(1, collect($this->getJson('/api/genders/all?search=Otro valor&with_trashed=1')->json('data.genders'))->count());
        $this->patchJson("/api/genders/restore/{$id}")->assertOk()->assertJsonPath('data.gender.deleted_at', null);
        $this->assertNotNull(Gender::find($id));

        // La ruta genérica de catálogos ya no existe
        $this->getJson('/api/catalogs/genders/all')->assertNotFound();
    }

    public function test_catalog_relations_are_synced_through_related_ids_and_returned_by_name(): void
    {
        $this->seed(CatalogsSeeder::class);
        Sanctum::actingAs($this->member('admin'));
        $ranks = Rank::pluck('id')->take(2)->all();

        $id = $this->postJson('/api/assignments/store', ['name' => 'Micrófonos', 'related_ids' => $ranks])->assertCreated()
            ->assertJsonCount(2, 'data.assignment.ranks')->assertJsonStructure(['data' => ['assignment' => ['ranks' => [['id', 'name']]]]])->json('data.assignment.id');
        $this->putJson("/api/assignments/update/{$id}", ['name' => 'Micrófonos', 'related_ids' => [$ranks[0]]])->assertOk()->assertJsonCount(1, 'data.assignment.ranks');
        $this->assertSame(1, Assignment::find($id)->ranks()->count());

        $this->getJson('/api/ranks/all')->assertOk()->assertJsonStructure(['data' => ['ranks' => [['id', 'name', 'assignments']], 'meta' => ['pagination' => self::PAGINATION]]]);
    }

    public function test_person_resource_and_collection_shape(): void
    {
        $this->seed(CatalogsSeeder::class);
        $c = $this->congregation();
        Sanctum::actingAs($this->member('admin', $c));

        $id = $this->postJson('/api/people/store', ['first_name' => 'Ana', 'last_name' => 'Gómez', 'gender_id' => Gender::first()->id])->assertCreated()
            ->assertJsonStructure(['data' => ['person' => ['id', 'congregation_id', 'first_name', 'last_name', 'full_name', 'phone_code', 'gender', 'relatives', 'created_at', 'deleted_at']]])
            ->assertJsonPath('data.person.full_name', 'Ana Gómez')->assertJsonPath('data.person.gender.id', Gender::first()->id)->json('data.person.id');

        $this->getJson('/api/people/all')->assertOk()
            ->assertJsonStructure(['data' => ['people' => [['id', 'has_audits', 'full_name', 'phone_code', 'congregation', 'created_at']], 'meta' => ['pagination' => self::PAGINATION]]])
            ->assertJsonPath('data.meta.pagination.total', 2)->assertJsonFragment(['id' => $id, 'full_name' => 'Ana Gómez']);
        $this->getJson("/api/people/find/{$id}")->assertOk()->assertJsonPath('data.person.id', $id);
    }

    public function test_user_resource_collection_and_session_shape(): void
    {
        $c = $this->congregation();
        $admin = $this->member('admin', $c);
        Sanctum::actingAs($admin);

        $this->getJson('/api/users/all')->assertOk()
            ->assertJsonStructure(['data' => ['users' => [['id', 'has_audits', 'username', 'active', 'person', 'roles', 'congregations', 'created_at']], 'meta' => ['pagination' => self::PAGINATION]]]);
        $this->getJson("/api/users/find/{$admin->id}")->assertOk()
            ->assertJsonPath('data.user.id', $admin->id)->assertJsonStructure(['data' => ['user' => ['id', 'username', 'active', 'person', 'roles', 'congregations']]]);

        // /auth/user: usuario (UserResource) + permisos, menú, congregaciones, is_global y no leídas
        $this->getJson('/api/auth/user')->assertOk()
            ->assertJsonStructure(['data' => ['user' => ['id', 'username', 'roles'], 'permissions', 'navegation', 'congregations', 'is_global', 'unread_notifications']])
            ->assertJsonPath('data.user.id', $admin->id)->assertJsonPath('data.is_global', false);
    }

    public function test_login_returns_the_user_resource_with_token(): void
    {
        $this->congregation();
        $user = $this->member('admin');
        $this->postJson('/api/auth/login', ['username' => $user->username, 'password' => 'secret123'])->assertOk()
            ->assertJsonStructure(['data' => ['user' => ['id', 'username'], 'permissions', 'navegation', 'congregations', 'is_global', 'unread_notifications', 'token']]);
    }
}
