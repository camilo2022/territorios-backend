<?php

namespace App\Http\Controllers;

use App\Http\Requests\Outing\StoreOutingRequest;
use App\Http\Requests\Outing\UpdateOutingRequest;

use App\Models\Block;
use App\Models\Outing;
use App\Models\Setting;
use App\Models\Territory;
use App\Services\PermissionService;
use App\Services\TerritoryService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OutingController extends CrudController
{
    protected string $model = Outing::class;
    protected array $with = ['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'meetingPoint', 'captain:id,name', 'auxiliary:id,name', 'blocks:id,code', 'record:id,outing_id,performed_on,completed'];
    protected array $search = ['notes', 'territory.number', 'territory.name', 'captain.name'];
    protected array $requests = ['store' => StoreOutingRequest::class, 'update' => UpdateOutingRequest::class];
    protected array $sortable = ['id', 'scheduled_at', 'created_at'];
    protected array $filters = ['territory_id', 'captain_id', 'status'];

    public function __construct(private TerritoryService $service)
    {
    }



    protected function query(Request $request): Builder
    {
        $query = parent::query($request);
        $user = $request->user();

        if ($request->filled('week')) { // 2026-W50
            [$year, $week] = explode('-W', $request->input('week')) + [null, null];
            $from = Carbon::now()->setISODate((int) $year, (int) $week)->startOfWeek();
            $query->whereBetween('scheduled_at', [$from, $from->copy()->endOfWeek()]);
        }

        return $query
            ->when($request->filled('congregation_id'), fn ($q) => $q->whereHas('territory', fn ($t) => $t->where('congregation_id', $request->integer('congregation_id'))))
            ->when($request->filled('from'), fn ($q) => $q->where('scheduled_at', '>=', Carbon::parse($request->input('from'))->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('scheduled_at', '<=', Carbon::parse($request->input('to'))->endOfDay()))
            ->when($request->boolean('upcoming'), fn ($q) => $q->where('scheduled_at', '>=', now()->startOfDay())->where('status', 'scheduled'))
            ->when($request->boolean('mine'), fn ($q) => $q->where(fn ($w) => $w->where('captain_id', $user->id)->orWhere('auxiliary_id', $user->id)));
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        $user = $request->user();
        if (! $model) {
            $data['created_by'] = $user->id;
        }
        $changesCaptain = ! $model || (int) $data['captain_id'] !== $model->captain_id || (($data['auxiliary_id'] ?? null) != $model->auxiliary_id);
        if ($changesCaptain && ! in_array('outings.assign_captain', app(PermissionService::class)->names($user), true)) {
            throw new \DomainException('No tienes permiso para asignar o cambiar capitanes.');
        }
        if ($model && $model->status === 'completed') {
            throw new \DomainException('La salida ya fue registrada y no se puede modificar.');
        }

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if (array_key_exists('block_ids', $data)) {
            $model->blocks()->sync($data['block_ids'] ?? []);
        }
        $notifications = app(\App\Services\NotificationService::class);
        if ($model->wasRecentlyCreated) {
            $notifications->outingCreated($model, $request->user());
        } elseif ($model->wasChanged('territory_id')) {
            $notifications->outingTerritoryChanged($model, $request->user());
        }
    }

    protected function present(Model $model): mixed
    {
        $arr = $model->toArray();
        $arr['warnings'] = [];
        $last = $model->territory?->last_worked_at;
        if ($model->status === 'scheduled' && $last) {
            $days = (int) $last->copy()->startOfDay()->diffInDays($model->scheduled_at->copy()->startOfDay(), false);
            if ($days >= 0 && $days < (int) Setting::get('warn_recent_days')) {
                $arr['warnings'][] = "El territorio se trabajó hace {$days} día(s) ({$last->toDateString()}).";
            }
        }
        if ($model->territory) {
            unset($arr['territory']['last_worked_at']);
            $arr['territory']['last_worked_at'] = $last?->toDateString();
        }

        return $arr;
    }

    /** Mis salidas (capitán o auxiliar). */
    public function mine(Request $request)
    {
        $request->merge(['mine' => true]);

        return $this->all($request);
    }

    /** Territorios con más tiempo sin trabajar, para sugerir a dónde ir. */
    public function suggestions()
    {
        $territories = Territory::orderByRaw('last_worked_at is not null, last_worked_at asc')->limit(10)->get();
        $stats = $this->service->statsFor($territories);

        return $this->successResponse($territories->map(fn ($t) => [
            'id' => $t->id, 'number' => $t->number, 'name' => $t->name, 'color' => $t->color, 'status' => $t->status,
            'last_worked_at' => $t->last_worked_at?->toDateString(),
            'days_since' => $t->last_worked_at ? (int) $t->last_worked_at->copy()->startOfDay()->diffInDays(now()->startOfDay()) : null,
            'progress' => $stats[$t->id]['progress'], 'pending_blocks' => $stats[$t->id]['pending_blocks'] + $stats[$t->id]['partial_blocks'],
        ])->values());
    }

    /** Manzanas del territorio que aún faltan en el ciclo abierto (para asignar la próxima salida solo a lo pendiente). */
    public function pendingBlocks($territoryId)
    {
        $territory = Territory::findOrFail($territoryId);
        $blocks = $this->service->blocksWithStatus($territory, false)->where('cycle_status', '!=', 'complete')->values();

        return $this->successResponse($blocks->map(fn ($b) => ['id' => $b->id, 'code' => $b->code, 'cycle_status' => $b->cycle_status, 'neighborhood' => $b->neighborhood?->name]));
    }

    /** El capitán registra lo trabajado en la salida. */
    public function record(Request $request, $id)
    {
        try {
            $outing = Outing::findOrFail($id);
            $user = $request->user();
            $mine = in_array($user->id, [$outing->captain_id, $outing->auxiliary_id], true);
            if (! $mine && ! in_array('outings.update', app(PermissionService::class)->names($user), true)) {
                throw new \DomainException('Solo el capitán o el auxiliar de la salida puede registrar lo trabajado.');
            }

            $data = $request->validate(RecordController::recordRules(false), [], (new RecordController($this->service))->labelsPublic());
            $data['outing_id'] = $outing->id;
            $record = $this->service->record($data, $user);

            return $this->successResponse($record->load('blocks'), 'Registro guardado.', 201);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
