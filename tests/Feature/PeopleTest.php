<?php

namespace Tests\Feature;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\Country;
use App\Models\Group;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\Person;
use App\Models\Territory;
use App\Services\TerritoryBlocks;
use Database\Seeders\CatalogsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/** Personas, catálogos (items/subitems), grupos, familias, salidas por persona y destinatarios de notificaciones. */
class PeopleTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    private function personPayload(array $extra = []): array
    {
        return $extra + [
            'first_name' => 'Pepito', 'last_name' => 'Perez', 'document' => '123', 'document_type_id' => DocumentType::first()->id,
            'gender_id' => Gender::first()->id, 'rank_id' => Rank::where('name', 'Publicador')->value('id'),
            'dialing_country_id' => Country::updateOrCreate(['name' => 'Colombia'], ['iso2' => 'CO', 'phone_code' => '57'])->id, 'phone' => '3001234567',
            'birth_date' => '1990-01-01', 'baptism_date' => '2010-05-01',
        ];
    }

    public function test_catalogs_relate_many_to_many_and_share_subitems(): void
    {
        $this->seed(CatalogsSeeder::class);
        $natural = PersonType::where('name', 'Natural')->first();
        $this->assertGreaterThan(1, $natural->documentTypes()->count());
        $this->assertSame(['Jurídica'], DocumentType::where('name', 'NIT')->first()->personTypes->pluck('name')->all());
        $this->assertSame('Jurídica', DocumentType::where('name', 'NIT')->first()->personType()->name);
        $this->assertSame(3, Rank::count());
        $this->assertSame(3, Assignment::where('name', 'No aplica')->first()->ranks()->count());

        Sanctum::actingAs($this->member('admin'));
        $id = $this->postJson('/api/assignments/store', ['name' => 'Sonido', 'related_ids' => [Rank::first()->id]])->assertCreated()->json('data.assignment.id');
        $this->assertSame(1, Assignment::find($id)->ranks()->count());
        $this->postJson('/api/assignments/store', ['name' => 'Sonido'])->assertStatus(422);
        $this->getJson('/api/ranks/all')->assertOk()->assertJsonPath('data.meta.pagination.total', 3);
    }

    public function test_person_with_phone_code_group_family_and_assignments(): void
    {
        $this->seed(CatalogsSeeder::class);
        $c = $this->congregation();
        Sanctum::actingAs($this->member('admin', $c));

        $this->postJson('/api/people/store', $this->personPayload(['first_name' => '']))->assertStatus(422)->assertJsonValidationErrors('first_name');
        $this->postJson('/api/people/store', $this->personPayload(['baptism_date' => '1980-01-01']))->assertStatus(422)->assertJsonValidationErrors('baptism_date');
        $res = $this->postJson('/api/people/store', $this->personPayload(['assignment_ids' => [Assignment::first()->id], 'birth_location_type' => 'city', 'birth_location_id' => $this->city()->id]))
            ->assertCreated()->assertJsonPath('data.person.phone_code', '57')->assertJsonPath('data.person.full_name', 'Pepito Perez')->assertJsonPath('data.person.congregation_id', $c->id);
        $head = $res->json('data.person.id');
        $this->postJson('/api/people/store', $this->personPayload(['document' => '123']))->assertStatus(422)->assertJsonValidationErrors('document');

        $wife = $this->postJson('/api/people/store', $this->personPayload(['first_name' => 'Tanita', 'document' => '124']))->json('data.person.id');
        $son = $this->postJson('/api/people/store', $this->personPayload(['first_name' => 'Juan', 'document' => '125']))->json('data.person.id');
        $this->putJson("/api/people/update/{$head}", $this->personPayload(['relatives' => [
            ['person_id' => $wife, 'kinship_id' => Kinship::where('name', 'Esposo(a)')->value('id')], ['person_id' => $son, 'kinship_id' => Kinship::where('name', 'Hijo(a)')->value('id')],
        ]]))->assertOk()->assertJsonCount(2, 'data.person.relatives');
        $this->getJson("/api/people/find/{$son}")->assertJsonPath('data.person.head.id', $head);
        $this->putJson("/api/people/update/{$head}", $this->personPayload(['relatives' => [['person_id' => $head]]]))->assertStatus(422);

        $g1 = $this->postJson('/api/groups/store', ['number' => 1, 'captain_id' => $head, 'assistant_id' => $wife, 'person_ids' => [$head, $wife, $son]])->assertCreated()->json('data.group.id');
        $this->postJson('/api/groups/store', ['number' => 1])->assertStatus(422)->assertJsonValidationErrors('number');
        $this->postJson('/api/groups/store', ['number' => 2, 'captain_id' => $head, 'assistant_id' => $head])->assertStatus(422);
        $g2 = $this->postJson('/api/groups/store', ['number' => 2, 'person_ids' => [$son]])->assertCreated()->json('data.group.id');
        // Una persona en un solo grupo: pasó al grupo 2
        $this->assertSame(2, Group::find($g1)->people()->count());
        $this->assertSame([$g2], Person::find($son)->groups->pluck('id')->all());
    }

    public function test_group_captain_edits_only_people_of_their_group(): void
    {
        $this->seed(CatalogsSeeder::class);
        $c = $this->congregation();
        $captainUser = $this->member('publisher', $c);
        $captainUser->givePermissionTo(['people.manage_group', 'people.find', 'people.all']);
        $mine = Person::withoutGlobalScopes()->create(['congregation_id' => $c->id, 'first_name' => 'Mio', 'last_name' => 'A']);
        $other = Person::withoutGlobalScopes()->create(['congregation_id' => $c->id, 'first_name' => 'Otro', 'last_name' => 'B']);
        $group = Group::create(['congregation_id' => $c->id, 'number' => 1, 'captain_id' => $captainUser->person_id]);
        $group->people()->sync([$mine->id]);
        Sanctum::actingAs($captainUser);

        $this->putJson("/api/people/update/{$mine->id}", $this->personPayload(['first_name' => 'Editado', 'document' => '900']))->assertOk();
        $this->putJson("/api/people/update/{$other->id}", $this->personPayload(['document' => '901']))->assertStatus(422);
    }

    public function test_captain_sees_outings_by_person_and_notification_recipients_filter(): void
    {
        $c = $this->congregation();
        $hood = $this->neighborhood();
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'AER-001', 'name' => 'Uno']);
        TerritoryBlocks::sync($t, $this->blockRow($hood, 2, $c));
        $captain = $this->member('captain', $c);
        $other = $this->member('captain', $c);
        $coordinator = $this->member('outing_coordinator', $c);
        Sanctum::actingAs($coordinator);
        $host = Person::withoutGlobalScopes()->create(['congregation_id' => $c->id, 'first_name' => 'Anfitrión', 'last_name' => 'X', 'address' => 'Cll 1', 'latitude' => 7.9, 'longitude' => -72.5]);
        $when = now()->next('Saturday')->setTime(9, 0)->toDateTimeString();
        $this->postJson('/api/outings/store', ['scheduled_at' => $when, 'territory_id' => $t->id, 'captain_id' => $captain->person_id, 'host_person_id' => $host->id])
            ->assertCreated()->assertJsonPath('data.outing.host.full_name', 'Anfitrión X')->assertJsonPath('data.outing.captain.id', $captain->person_id);

        Sanctum::actingAs($captain);
        $this->getJson('/api/outings/mine')->assertOk()->assertJsonPath('data.meta.pagination.total', 1);
        Sanctum::actingAs($other);
        $this->getJson('/api/outings/mine')->assertOk()->assertJsonPath('data.meta.pagination.total', 0);

        // Destinatarios: sin definir le llega a todos; definido solo a ese usuario
        $typeId = NotificationType::where('key', 'outing_created')->value('id');
        $this->assertSame(1, Notification::where('user_id', $other->id)->where('notification_type_id', $typeId)->count());
        Sanctum::actingAs($this->member('admin'));
        $type = $this->getJson('/api/notification_types/all')->assertOk()->json('data.notification_types');
        $id = collect($type)->firstWhere('key', 'outing_created')['id'];
        $this->putJson("/api/notification_types/update/{$id}", ['recipients' => [['type' => 'user', 'id' => $captain->id]]])->assertOk()->assertJsonCount(1, 'data.notification_type.recipients');
        $this->putJson("/api/notification_types/update/{$id}", ['active' => false])->assertOk();
    }

    public function test_login_by_username_or_person_email_and_not_preached_record(): void
    {
        $c = $this->congregation();
        $u = $this->member('captain', $c);
        $u->person->update(['email' => 'cap@example.com']);
        $this->postJson('/api/auth/login', ['username' => $u->username, 'password' => 'secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['username' => 'cap@example.com', 'password' => 'secret123'])->assertOk();

        $hood = $this->neighborhood();
        $t = Territory::create(['congregation_id' => $c->id, 'number' => 'AER-001', 'name' => 'Uno']);
        TerritoryBlocks::sync($t, $this->blockRow($hood, 2, $c));
        Sanctum::actingAs($u);
        $base = ['territory_id' => $t->id, 'performed_on' => now()->toDateString(), 'completed' => false];
        $this->postJson('/api/records/store', $base)->assertStatus(422);
        $this->postJson('/api/records/store', $base + ['not_preached' => true])->assertCreated();
    }
}
