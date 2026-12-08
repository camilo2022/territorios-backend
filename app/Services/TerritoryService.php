<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Outing;
use App\Models\PreachingRecord;
use App\Models\Setting;
use App\Models\Territory;
use App\Models\TerritoryCycle;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de ciclos y avance de los territorios.
 *
 * Un ciclo es una vuelta completa al territorio: empieza con el primer registro y se cierra cuando todas las manzanas
 * quedan completas. El avance es el del ciclo abierto; al cerrarlo vuelve a cero y queda la fecha de finalización.
 */
class TerritoryService
{
    private ?Carbon $staleSince = null;

    /** Estado de cada manzana en el ciclo abierto: [block_id => 'complete'|'partial']. */
    public function cycleBlockStates(?int $cycleId): array
    {
        if (! $cycleId) {
            return [];
        }

        return DB::table('preaching_record_blocks as rb')
            ->join('preaching_records as r', 'r.id', '=', 'rb.preaching_record_id')
            ->join('blocks as b', 'b.id', '=', 'rb.block_id')
            ->whereNull('r.deleted_at')->whereNull('b.deleted_at')->whereColumn('b.territory_id', 'r.territory_id')
            ->where('r.cycle_id', $cycleId)
            ->groupBy('rb.block_id')
            ->selectRaw("rb.block_id, max(rb.status = 'complete') as is_complete")
            ->get()
            ->mapWithKeys(fn ($row) => [$row->block_id => $row->is_complete ? 'complete' : 'partial'])
            ->all();
    }

    /** Estado de las manzanas en el ciclo abierto de varios territorios a la vez: [block_id => 'complete'|'partial']. */
    public function blockStates(Collection $territoryIds): array
    {
        $ids = $territoryIds->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $cycles = TerritoryCycle::whereIn('territory_id', $ids)->whereNull('ended_at')->pluck('id');

        return $this->statesQuery($cycles)->get()
            ->mapWithKeys(fn ($row) => [$row->block_id => $row->is_complete ? 'complete' : 'partial'])
            ->all();
    }

    /** Manzanas trabajadas en los ciclos indicados, con si alguna vez quedaron completas en ese ciclo. */
    private function statesQuery(Collection $cycleIds)
    {
        return DB::table('preaching_record_blocks as rb')
            ->join('preaching_records as r', 'r.id', '=', 'rb.preaching_record_id')
            ->join('blocks as b', 'b.id', '=', 'rb.block_id')
            ->whereNull('r.deleted_at')->whereNull('b.deleted_at')->whereColumn('b.territory_id', 'r.territory_id')
            ->whereIn('r.cycle_id', $cycleIds)
            ->groupBy('r.cycle_id', 'rb.block_id')
            ->selectRaw("r.cycle_id, rb.block_id, max(rb.status = 'complete') as is_complete");
    }

    /** Avance de varios territorios con pocas consultas. Devuelve [territory_id => stats]. */
    public function statsFor(Collection $territories): array
    {
        $ids = $territories->pluck('id');
        $totals = Block::whereIn('territory_id', $ids)->groupBy('territory_id')
            ->selectRaw('territory_id, count(*) as c')->pluck('c', 'territory_id');
        $cycles = TerritoryCycle::whereIn('territory_id', $ids)->whereNull('ended_at')->orderBy('id')->get()->keyBy('territory_id');

        $states = $this->statesQuery($cycles->pluck('id'))->get()->groupBy('cycle_id');

        $weight = (float) Setting::get('partial_block_weight');
        $out = [];
        foreach ($territories as $t) {
            $total = (int) ($totals[$t->id] ?? 0);
            $cycle = $cycles[$t->id] ?? null;
            $rows = $cycle ? ($states[$cycle->id] ?? collect()) : collect();
            $complete = $rows->where('is_complete', 1)->count();
            $partial = $rows->where('is_complete', 0)->count();
            $out[$t->id] = [
                'total_blocks' => $total,
                'complete_blocks' => $complete,
                'partial_blocks' => $partial,
                'pending_blocks' => max(0, $total - $complete - $partial),
                'progress' => $total ? (int) round(($complete + $partial * $weight) / $total * 100) : 0,
                'cycle_started_at' => $cycle?->started_at?->toDateString(),
            ];
        }

        return $out;
    }

    /** Color lógico para el mapa: recent (verde), stale (amarillo: hace tiempo o parcial), pending (rojo: nunca/pendiente). */
    public function mapStatus(?Carbon $lastWorked, ?string $cycleState = null): string
    {
        if ($cycleState === 'partial') {
            return 'stale';
        }
        if (! $lastWorked) {
            return 'pending';
        }

        // El umbral se lee una vez por petición: el mapa por manzanas lo evalúa cientos de veces
        $this->staleSince ??= now()->subDays((int) Setting::get('stale_days'))->startOfDay();

        return $lastWorked->gte($this->staleSince) ? 'recent' : 'stale';
    }

    /** Manzanas del territorio con su estado en el ciclo abierto (cycle_status) y su color lógico (map_status). */
    public function blocksWithStatus(Territory $t, bool $geometry = true): Collection
    {
        $states = $this->cycleBlockStates($t->openCycle()?->id);

        return $t->blocks()->withoutGlobalScopes()->whereNull('blocks.deleted_at')->with('neighborhood:id,name')->get()->map(function (Block $b) use ($states, $geometry) {
            $state = $states[$b->id] ?? 'pending';
            $b->setAttribute('cycle_status', $state);
            $b->setAttribute('map_status', $this->mapStatus($b->last_worked_at, $state));
            if (! $geometry) {
                $b->makeHidden('geometry');
            }

            return $b;
        });
    }

    /** Registra lo trabajado en una salida (o suelto) y recalcula ciclo, avance y estado del territorio. */
    public function record(array $d, User $user): PreachingRecord
    {
        return DB::transaction(function () use ($d, $user) {
            if (! empty($d['client_uuid']) && ($existing = PreachingRecord::where('client_uuid', $d['client_uuid'])->first())) {
                return $existing->load('blocks'); // ya llegó (reintento del modo sin conexión)
            }

            $outing = ! empty($d['outing_id']) ? Outing::lockForUpdate()->findOrFail($d['outing_id']) : null;
            if ($outing) {
                if ($outing->record()->exists()) {
                    throw new \DomainException('Esta salida ya tiene un registro de predicación.');
                }
                if ($outing->status === 'cancelled') {
                    throw new \DomainException('La salida está cancelada.');
                }
                $d['territory_id'] = $outing->territory_id;
            }

            $territory = Territory::lockForUpdate()->findOrFail($d['territory_id']);
            $performed = Carbon::parse($d['performed_on'])->toDateString();
            $blockIds = $territory->blocks()->pluck('id');
            $completed = (bool) $d['completed'];

            if ($completed) {
                $items = $blockIds->map(fn ($id) => ['block_id' => $id, 'status' => 'complete', 'note' => null])->all();
            } else {
                $items = collect($d['blocks'] ?? [])->unique('block_id')->map(fn ($b) => [
                    'block_id' => (int) $b['block_id'], 'status' => $b['status'], 'note' => $b['note'] ?? null,
                ])->values()->all();
                if (! count($items) && empty($d['not_preached'])) {
                    throw new \DomainException('Marca al menos una manzana trabajada o indica que el territorio se completó.');
                }
                foreach ($items as $i) {
                    if (! $blockIds->contains($i['block_id'])) {
                        throw new \DomainException('Una de las manzanas no pertenece al territorio.');
                    }
                }
            }

            $cycle = $territory->openCycle() ?? $territory->cycles()->create(['started_at' => $performed]);

            $record = PreachingRecord::create([
                'client_uuid' => $d['client_uuid'] ?? null,
                'outing_id' => $outing?->id,
                'territory_id' => $territory->id,
                'captain_id' => $outing?->captain_id ?? $user->person_id,
                'cycle_id' => $cycle->id,
                'performed_on' => $performed,
                'completed' => $completed,
                'participants' => $d['participants'] ?? null,
                'duration_minutes' => $d['duration_minutes'] ?? null,
                'observations' => $d['observations'] ?? null,
            ]);
            $record->blocks()->createMany($items);

            Block::whereIn('id', collect($items)->pluck('block_id'))
                ->where(fn ($q) => $q->whereNull('last_worked_at')->orWhere('last_worked_at', '<', $performed))
                ->update(['last_worked_at' => $performed]);

            if (! $territory->last_worked_at || $territory->last_worked_at->toDateString() < $performed) {
                $territory->last_worked_at = $performed;
            }

            $states = $this->cycleBlockStates($cycle->id);
            $allDone = $completed || ($blockIds->count() > 0 && collect($states)->where(fn ($s) => $s === 'complete')->count() >= $blockIds->count());
            if ($allDone) {
                $cycle->update(['ended_at' => $performed]);
                $territory->status = 'completed';
                $territory->last_completed_at = $performed;
            } else {
                $territory->status = 'in_progress';
            }
            $territory->save();

            $outing?->update(['status' => 'completed']);

            app(NotificationService::class)->territoryWorked($record, $territory, $user);

            return $record->load('blocks');
        });
    }
}
