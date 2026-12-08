<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Congregation;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Models\Outing;
use App\Models\Person;
use App\Models\PreachingRecord;
use App\Models\Territory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Crea las notificaciones (pantalla "Eventos" y campana). Cada método corresponde a un tipo de Notification::TYPES.
 * UNA FILA POR USUARIO DESTINATARIO (con su propio read_at): al ocurrir el evento se resuelven los destinatarios del tipo
 * y se insertan todas las filas en lote.
 *
 * Destinatarios:
 * - Tipo inactivo: no se crea nada. Usuarios inactivos: nunca reciben.
 * - Tipo sin destinatarios definidos: todos los usuarios activos de la congregación del evento y los administradores
 *   globales (usuarios sin congregaciones).
 * - Tipo con destinatarios: de esos mismos usuarios, los que coinciden por id, permiso (directo o de un rol), rol,
 *   rango (people.rank_id) o asignación de su persona.
 * El actor que provoca el evento también la recibe: la pantalla "Eventos" es el historial de lo que pasa.
 */
class NotificationService
{
    /** Pantalla (ruta de la app) a la que lleva cada tipo de registro de origen (alias del morph map). */
    private const PATHS = ['congregation' => '/congregations', 'territory' => '/territories', 'outing' => '/outings', 'person' => '/people'];

    /** Tipo del catálogo (se crea si no existe, con el nombre de Notification::TYPES). */
    public function type(string $key): NotificationType
    {
        return NotificationType::firstOrCreate(['key' => $key], ['name' => Notification::TYPES[$key][0] ?? $key]);
    }

    /** Ids de los usuarios que reciben un tipo de notificación para una congregación. */
    public function recipients(NotificationType $type, ?int $congregationId): Collection
    {
        $users = User::query()->where('active', true)->where(function ($q) use ($congregationId) {
            // administradores globales: sin congregaciones
            $q->whereNotIn('users.id', DB::table('model_has_congregations')->where('model_type', 'user')->select('model_id'));
            $congregationId && $q->orWhereIn('users.id', DB::table('model_has_congregations')->where('model_type', 'user')->where('congregation_id', $congregationId)->select('model_id'));
        });

        $recipients = $type->recipients()->get()->groupBy('recipient_type')->map(fn ($rows) => $rows->pluck('recipient_id')->all());
        if ($recipients->isNotEmpty()) {
            $users->where(function ($q) use ($recipients) {
                if ($ids = $recipients->get('user')) {
                    $q->orWhereIn('users.id', $ids);
                }
                if ($ids = $recipients->get('permission')) {
                    $q->orWhereHas('permissions', fn ($p) => $p->whereIn('permissions.id', $ids))
                        ->orWhereHas('roles', fn ($r) => $r->whereHas('permissions', fn ($p) => $p->whereIn('permissions.id', $ids)));
                }
                if ($ids = $recipients->get('role')) {
                    $q->orWhereHas('roles', fn ($r) => $r->whereIn('roles.id', $ids));
                }
                if ($ids = $recipients->get('rank')) {
                    $q->orWhereIn('users.person_id', Person::withoutGlobalScopes()->whereIn('rank_id', $ids)->select('id'));
                }
                if ($ids = $recipients->get('assignment')) {
                    $q->orWhereIn('users.person_id', DB::table('model_has_subitems')->where('model_type', 'person')->whereIn('subitem_id', $ids)->select('model_id'));
                }
            });
        }

        return $users->pluck('users.id');
    }

    /** Crea una notificación por destinatario (inserción en lote). Devuelve cuántas creó. */
    public function notify(string $type, ?int $congregationId, string $message, ?string $modelType = null, ?int $modelId = null, ?Carbon $at = null): int
    {
        $catalog = $this->type($type);
        if (($catalog->active ?? true) === false) { // un tipo recién creado aún no trae el valor por defecto de la base
            return 0;
        }
        $userIds = $this->recipients($catalog, $congregationId);
        if ($userIds->isEmpty()) {
            return 0;
        }

        $at ??= now();
        $rows = $userIds->map(fn ($userId) => [
            'notification_type_id' => $catalog->id, 'user_id' => $userId, 'congregation_id' => $congregationId,
            'title' => Notification::TYPES[$type][0] ?? $type, 'message' => $message,
            'path' => $modelType && $modelId && isset(self::PATHS[$modelType]) ? self::PATHS[$modelType].'/'.$modelId : null,
            'model_type' => $modelType, 'model_id' => $modelId, 'read_at' => null, 'created_at' => $at, 'updated_at' => $at,
        ])->all();
        foreach (array_chunk($rows, 500) as $chunk) {
            Notification::insert($chunk);
        }

        return count($rows);
    }

    private function actorName(?User $actor): string
    {
        return ($actor ?? auth('sanctum')->user())?->name ?? 'Alguien';
    }

    public function congregationSaved(Congregation $c, bool $created, ?User $actor = null): void
    {
        $city = $c->city?->name;
        $this->notify($created ? 'congregation_created' : 'congregation_updated', $c->id,
            $this->actorName($actor).($created ? ' creó la congregación ' : ' editó la congregación ').$c->name.($city ? " ($city)" : '').'.',
            'congregation', $c->id);
    }

    /** @param array<string> $names barrios agregados */
    public function neighborhoodsAssigned(Congregation $c, array $names, ?User $actor = null, ?Carbon $at = null): void
    {
        if (! $names) {
            return;
        }
        $list = count($names) > 4 ? implode(', ', array_slice($names, 0, 4)).' y '.(count($names) - 4).' más' : implode(', ', $names);
        $this->notify('neighborhood_assigned', $c->id,
            $this->actorName($actor).' asignó a '.$c->name.(count($names) === 1 ? ' el barrio ' : ' los barrios ').$list.'.',
            'congregation', $c->id, $at);
    }

    public function personCreated(Person $p, ?User $actor = null): void
    {
        $this->notify('person_created', $p->congregation_id, $this->actorName($actor)." registró a {$p->full_name}.", 'person', $p->id);
    }

    public function territoryCreated(Territory $t, int $blocks, ?User $actor = null, ?Carbon $at = null): void
    {
        $hood = $t->neighborhood?->name;
        $this->notify('territory_created', $t->congregation_id,
            $this->actorName($actor)." creó el territorio {$t->number} · {$t->name}".($hood ? " en $hood" : '')." ($blocks ".($blocks === 1 ? 'manzana' : 'manzanas').').',
            'territory', $t->id, $at);
    }

    public function outingCreated(Outing $o, ?User $actor = null, ?Carbon $at = null): void
    {
        $o->loadMissing('territory', 'captain', 'host');
        $when = $o->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a');
        $this->notify('outing_created', $o->territory?->congregation_id,
            $this->actorName($actor)." programó la salida del $when al territorio {$o->territory?->number} con {$o->captain?->full_name}".($o->host ? " (casa de {$o->host->full_name}".($o->host->address ? ", {$o->host->address}" : '').')' : '').'.',
            'outing', $o->id, $at);
    }

    public function outingTerritoryChanged(Outing $o, ?User $actor = null): void
    {
        $o->loadMissing('territory');
        $when = $o->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM');
        $this->notify('outing_territory', $o->territory?->congregation_id,
            $this->actorName($actor)." asignó el territorio {$o->territory?->number} · {$o->territory?->name} a la salida del $when.",
            'outing', $o->id);
    }

    public function territoryWorked(PreachingRecord $r, Territory $t, ?User $actor = null): void
    {
        $count = $r->blocks()->count();
        $partial = $r->blocks()->where('status', 'partial')->count();
        $total = Block::withoutGlobalScopes()->where('territory_id', $t->id)->whereNull('deleted_at')->count();
        $state = $r->completed ? 'completo' : 'parcial';
        // El evento queda con la fecha de lo trabajado (si se registra tarde, aparece en su día)
        $at = $r->performed_on->isToday() ? null : $r->performed_on->copy()->setTime(12, 0);
        $this->notify('territory_worked', $t->congregation_id,
            $this->actorName($actor)." registró {$t->number} · {$state} · ".($r->completed ? "$count ".($count === 1 ? 'manzana' : 'manzanas') : "$count de $total manzanas").($partial && ! $r->completed ? " ($partial a medias)" : '').'.',
            'territory', $t->id, $at);
    }
}
