<?php

namespace App\Services;

use App\Models\Congregation;
use App\Models\Notification;
use App\Models\Outing;
use App\Models\PreachingRecord;
use App\Models\Territory;
use App\Models\User;
use Carbon\Carbon;

/**
 * Crea las notificaciones (pantalla "Eventos" y campana). Cada método corresponde a un tipo de Notification::TYPES y
 * guarda el título, el mensaje, la congregación, quién lo hizo y la entidad a abrir (subject_type / subject_id).
 */
class NotificationService
{
    public function notify(string $type, ?int $congregationId, string $message, ?User $actor, ?string $subjectType = null, ?int $subjectId = null, array $data = [], ?Carbon $at = null): Notification
    {
        $n = new Notification([
            'congregation_id' => $congregationId, 'type' => $type, 'title' => Notification::TYPES[$type][0] ?? $type,
            'message' => mb_substr($message, 0, 500), 'user_id' => $actor?->id ?? auth('sanctum')->id(),
            'subject_type' => $subjectType, 'subject_id' => $subjectId, 'data' => $data ?: null,
        ]);
        if ($at) {
            $n->created_at = $at;
            $n->updated_at = $at;
        }
        $n->save();

        return $n;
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
            $actor, 'congregation', $c->id);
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
            $actor, 'congregation', $c->id, ['count' => count($names)], $at);
    }

    public function territoryCreated(Territory $t, int $blocks, ?User $actor = null, ?Carbon $at = null): void
    {
        $hood = $t->neighborhood?->name;
        $this->notify('territory_created', $t->congregation_id,
            $this->actorName($actor)." creó el territorio {$t->number} · {$t->name}".($hood ? " en $hood" : '')." ($blocks ".($blocks === 1 ? 'manzana' : 'manzanas').').',
            $actor, 'territory', $t->id, ['blocks' => $blocks], $at);
    }

    public function outingCreated(Outing $o, ?User $actor = null, ?Carbon $at = null): void
    {
        $o->loadMissing('territory', 'captain', 'meetingPoint');
        $when = $o->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a');
        $this->notify('outing_created', $o->territory?->congregation_id,
            $this->actorName($actor)." programó la salida del $when al territorio {$o->territory?->number} con {$o->captain?->name}".($o->meetingPoint ? " (punto: {$o->meetingPoint->name})" : '').'.',
            $actor, 'outing', $o->id, ['territory_id' => $o->territory_id], $at);
    }

    public function outingTerritoryChanged(Outing $o, ?User $actor = null): void
    {
        $o->loadMissing('territory');
        $when = $o->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM');
        $this->notify('outing_territory', $o->territory?->congregation_id,
            $this->actorName($actor)." asignó el territorio {$o->territory?->number} · {$o->territory?->name} a la salida del $when.",
            $actor, 'outing', $o->id, ['territory_id' => $o->territory_id]);
    }

    public function territoryWorked(PreachingRecord $r, Territory $t, ?User $actor = null): void
    {
        $count = $r->blocks()->count();
        $partial = $r->blocks()->where('status', 'partial')->count();
        $total = \App\Models\Block::withoutGlobalScopes()->where('territory_id', $t->id)->whereNull('deleted_at')->count();
        $state = $r->completed ? 'completo' : 'parcial';
        // El evento queda con la fecha de lo trabajado (si se registra tarde, aparece en su día)
        $at = $r->performed_on->isToday() ? null : $r->performed_on->copy()->setTime(12, 0);
        $this->notify('territory_worked', $t->congregation_id,
            $this->actorName($actor)." registró {$t->number} · {$state} · ".($r->completed ? "$count ".($count === 1 ? 'manzana' : 'manzanas') : "$count de $total manzanas").($partial && ! $r->completed ? " ($partial a medias)" : '').'.',
            $actor, 'territory', $t->id, ['record_id' => $r->id, 'completed' => $r->completed, 'blocks' => $count, 'partial' => $partial], $at);
    }
}
