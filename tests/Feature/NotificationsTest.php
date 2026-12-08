<?php

namespace Tests\Feature;

use App\Models\Catalogs\Rank;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\NotificationTypeRecipient;
use App\Models\Permission;
use App\Models\Role;
use App\Services\NotificationService;
use Database\Seeders\CatalogsSeeder;
use Database\Seeders\NotificationTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTerritories;
use Tests\TestCase;

/** Notificaciones: una fila por usuario destinatario (con su read_at), destinatarios por tipo, tipo inactivo y lectura propia. */
class NotificationsTest extends TestCase
{
    use BuildsTerritories, RefreshDatabase;

    private function fire(?int $congregationId, string $type = 'territory_created'): int
    {
        return app(NotificationService::class)->notify($type, $congregationId, 'Algo pasó.', 'territory', 1);
    }

    private function typeId(string $key = 'territory_created'): int
    {
        return NotificationType::where('key', $key)->value('id');
    }

    public function test_seeder_creates_one_type_per_key(): void
    {
        $this->seed(NotificationTypesSeeder::class);
        $this->seed(NotificationTypesSeeder::class);
        $this->assertSame(count(Notification::TYPES), NotificationType::count());
    }

    public function test_one_row_per_recipient_user_of_the_congregation_plus_global_admins(): void
    {
        $c = $this->congregation();
        $other = $this->congregation('Otra');
        $captain = $this->member('captain', $c);
        $publisher = $this->member('publisher', $c);
        $inactive = $this->member('publisher', $c);
        $inactive->update(['active' => false]);
        $outsider = $this->member('captain', $other);
        $global = $this->member('admin');

        $this->assertSame(3, $this->fire($c->id));
        $rows = Notification::where('notification_type_id', $this->typeId())->get();
        $this->assertEqualsCanonicalizing([$captain->id, $publisher->id, $global->id], $rows->pluck('user_id')->all());
        $this->assertNull($rows->first()->read_at);
        $this->assertSame($c->id, $rows->first()->congregation_id);
        $this->assertSame('territory', $rows->first()->model_type);
        $this->assertNotContains($outsider->id, $rows->pluck('user_id')->all());
        $this->assertNotContains($inactive->id, $rows->pluck('user_id')->all());
    }

    public function test_recipients_by_rank_permission_role_and_user(): void
    {
        $this->seed(CatalogsSeeder::class);
        $c = $this->congregation();
        $captain = $this->member('captain', $c);
        $publisher = $this->member('publisher', $c);
        $coordinator = $this->member('outing_coordinator', $c);
        $elder = Rank::where('name', '!=', 'Publicador')->first();
        $publisher->person->update(['rank_id' => $elder->id]);
        $type = NotificationType::create(['key' => 'territory_created', 'name' => 'Territorio creado']);
        $ids = fn () => Notification::where('notification_type_id', $type->id)->pluck('user_id')->all();
        $set = function (string $kind, int $id) use ($type) {
            $type->recipients()->delete();
            NotificationTypeRecipient::create(['notification_type_id' => $type->id, 'recipient_type' => $kind, 'recipient_id' => $id]);
            Notification::query()->delete();
        };

        $set('rank', $elder->id);
        $this->fire($c->id);
        $this->assertSame([$publisher->id], $ids());

        $set('permission', Permission::where('name', 'records.store')->value('id')); // lo trae el rol capitán
        $this->fire($c->id);
        $this->assertSame([$captain->id], $ids());

        $set('role', Role::where('name', 'outing_coordinator')->value('id'));
        $this->fire($c->id);
        $this->assertSame([$coordinator->id], $ids());

        $set('user', $publisher->id);
        $this->fire($c->id);
        $this->assertSame([$publisher->id], $ids());
    }

    public function test_inactive_type_creates_nothing(): void
    {
        $c = $this->congregation();
        $this->member('captain', $c);
        $this->fire($c->id);
        Notification::query()->delete();
        NotificationType::where('key', 'territory_created')->update(['active' => false]);
        $this->assertSame(0, $this->fire($c->id));
        $this->assertSame(0, Notification::count());
    }

    public function test_user_marks_own_notifications_as_read_and_never_sees_others(): void
    {
        $c = $this->congregation();
        $a = $this->member('captain', $c);
        $b = $this->member('captain', $c);
        $this->fire($c->id);
        $this->fire($c->id, 'territory_worked');

        Sanctum::actingAs($a);
        $list = $this->getJson('/api/notifications/all')->assertOk()->assertJsonPath('data.meta.pagination.total', 2)->assertJsonPath('data.unread', 2);
        $this->assertSame([$a->id], Notification::whereIn('id', collect($list->json('data.notifications'))->pluck('id'))->pluck('user_id')->unique()->all());
        $mine = $list->json('data.notifications.0.id');
        $theirs = Notification::where('user_id', $b->id)->value('id');

        $this->patchJson("/api/notifications/read/{$mine}")->assertOk()->assertJsonPath('data.unread', 1);
        $this->assertNotNull(Notification::find($mine)->read_at);
        $this->getJson('/api/notifications/all?only_unread=1')->assertJsonPath('data.meta.pagination.total', 1);

        // Una ajena no se marca (ni cambia su read_at)
        $this->patchJson("/api/notifications/read/{$theirs}")->assertNotFound();
        $this->assertNull(Notification::find($theirs)->read_at);

        $this->postJson('/api/notifications/read_all')->assertOk()->assertJsonPath('data.unread', 0);
        $this->assertSame(0, Notification::where('user_id', $a->id)->whereNull('read_at')->count());
        $this->assertSame(2, Notification::where('user_id', $b->id)->whereNull('read_at')->count());

        Sanctum::actingAs($b);
        $this->getJson('/api/notifications/all')->assertJsonPath('data.unread', 2);
        $this->patchJson('/api/notifications/read/999999')->assertStatus(422);
    }
}
