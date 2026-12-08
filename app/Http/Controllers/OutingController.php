<?php

namespace App\Http\Controllers;

use App\Http\Requests\Outing\OutingAllRequest;
use App\Http\Requests\Outing\OutingDeleteRequest;
use App\Http\Requests\Outing\OutingFindRequest;
use App\Http\Requests\Outing\OutingMineRequest;
use App\Http\Requests\Outing\OutingPendingBlocksRequest;
use App\Http\Requests\Outing\OutingRecordRequest;
use App\Http\Requests\Outing\OutingRestoreRequest;
use App\Http\Requests\Outing\OutingStoreRequest;
use App\Http\Requests\Outing\OutingSuggestionsRequest;
use App\Http\Requests\Outing\OutingUpdateRequest;
use App\Http\Resources\Outing\OutingCollection;
use App\Http\Resources\Outing\OutingResource;
use App\Http\Resources\Record\RecordResource;
use App\Models\Outing;
use App\Models\Territory;
use App\Services\NotificationService;
use App\Services\PermissionService;
use App\Services\TerritoryService;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OutingController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    public function all(OutingAllRequest $request)
    {
        try {
            $outings = Outing::with(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed'])
                ->when($request->filled('territory_id'), fn ($query) => $query->where('territory_id', $request->input('territory_id')))
                ->when($request->filled('captain_id'), fn ($query) => $query->where('captain_id', $request->input('captain_id')))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                ->when($request->filled('week'), function ($query) use ($request) { // 2026-W50
                    [$year, $week] = explode('-W', $request->input('week')) + [null, null];
                    $from = Carbon::now()->setISODate((int) $year, (int) $week)->startOfWeek();

                    return $query->whereBetween('scheduled_at', [$from, $from->copy()->endOfWeek()]);
                })
                ->when($request->filled('congregation_id'), fn ($query) => $query->whereHas('territory', fn ($t) => $t->where('congregation_id', $request->integer('congregation_id'))))
                ->when($request->filled('from'), fn ($query) => $query->where('scheduled_at', '>=', Carbon::parse($request->input('from'))->startOfDay()))
                ->when($request->filled('to'), fn ($query) => $query->where('scheduled_at', '<=', Carbon::parse($request->input('to'))->endOfDay()))
                ->when($request->boolean('upcoming'), fn ($query) => $query->where('scheduled_at', '>=', now()->startOfDay())->where('status', 'scheduled'))
                ->when($request->boolean('mine'), fn ($query) => $query->where(fn ($w) => $w->where('captain_id', $request->user()->person_id ?: 0)->orWhere('auxiliary_id', $request->user()->person_id ?: 0)))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $outings = $outings->paginate($request->integer('per_page', max($outings->count(), 1)));

            return $this->successResponse(
                new OutingCollection($outings),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Mis salidas (capitán o auxiliar). */
    public function mine(OutingMineRequest $request)
    {
        try {
            $outings = Outing::with(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed'])
                ->when($request->filled('territory_id'), fn ($query) => $query->where('territory_id', $request->input('territory_id')))
                ->when($request->filled('captain_id'), fn ($query) => $query->where('captain_id', $request->input('captain_id')))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                ->when($request->filled('week'), function ($query) use ($request) { // 2026-W50
                    [$year, $week] = explode('-W', $request->input('week')) + [null, null];
                    $from = Carbon::now()->setISODate((int) $year, (int) $week)->startOfWeek();

                    return $query->whereBetween('scheduled_at', [$from, $from->copy()->endOfWeek()]);
                })
                ->when($request->filled('congregation_id'), fn ($query) => $query->whereHas('territory', fn ($t) => $t->where('congregation_id', $request->integer('congregation_id'))))
                ->when($request->filled('from'), fn ($query) => $query->where('scheduled_at', '>=', Carbon::parse($request->input('from'))->startOfDay()))
                ->when($request->filled('to'), fn ($query) => $query->where('scheduled_at', '<=', Carbon::parse($request->input('to'))->endOfDay()))
                ->when($request->boolean('upcoming'), fn ($query) => $query->where('scheduled_at', '>=', now()->startOfDay())->where('status', 'scheduled'))
                ->where(fn ($query) => $query->where('captain_id', $request->user()->person_id ?: 0)->orWhere('auxiliary_id', $request->user()->person_id ?: 0))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $outings = $outings->paginate($request->integer('per_page', max($outings->count(), 1)));

            return $this->successResponse(
                new OutingCollection($outings),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function find(OutingFindRequest $request, $id)
    {
        try {
            $outing = Outing::with(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new OutingResource($outing),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function store(OutingStoreRequest $request)
    {
        try {
            $outing = DB::transaction(function () use ($request) {
                $user = $request->user();
                $outing = new Outing();
                $changesCaptain = true;
                if ($changesCaptain && ! in_array('outings.assign_captain', app(PermissionService::class)->names($user), true)) {
                    throw new \DomainException('No tienes permiso para asignar o cambiar capitanes.');
                }

                $outing->scheduled_at = $request->input('scheduled_at');
                $outing->territory_id = $request->input('territory_id');
                $outing->captain_id = $request->input('captain_id');
                $outing->auxiliary_id = $request->input('auxiliary_id');
                $outing->host_person_id = $request->input('host_person_id');
                if ($request->has('status')) {
                    $outing->status = $request->input('status');
                }
                $outing->notes = $request->input('notes');
                $outing->created_by = $user->id;
                $outing->save();

                if ($request->has('block_ids')) {
                    $outing->blocks()->sync($request->input('block_ids') ?? []);
                }
                app(NotificationService::class)->outingCreated($outing, $user);

                return $outing;
            });

            $outing->load(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed']);

            return $this->successResponse(
                new OutingResource($outing),
                $this->getMessage('Success'),
                201
            );
        } catch (\DomainException $e) {
            return $this->errorResponse(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function update(OutingUpdateRequest $request, $id)
    {
        try {
            $outing = DB::transaction(function () use ($request, $id) {
                $user = $request->user();
                $outing = Outing::findOrFail($id);
                $changesCaptain = (int) $request->input('captain_id') !== $outing->captain_id || ($request->input('auxiliary_id') != $outing->auxiliary_id);
                if ($changesCaptain && ! in_array('outings.assign_captain', app(PermissionService::class)->names($user), true)) {
                    throw new \DomainException('No tienes permiso para asignar o cambiar capitanes.');
                }

                $outing->scheduled_at = $request->input('scheduled_at');
                $outing->territory_id = $request->input('territory_id');
                $outing->captain_id = $request->input('captain_id');
                $outing->auxiliary_id = $request->input('auxiliary_id');
                $outing->host_person_id = $request->input('host_person_id');
                if ($request->has('status')) {
                    $outing->status = $request->input('status');
                }
                $outing->notes = $request->input('notes');
                $outing->save();

                if ($request->has('block_ids')) {
                    $outing->blocks()->sync($request->input('block_ids') ?? []);
                }
                if ($outing->wasChanged('territory_id')) {
                    app(NotificationService::class)->outingTerritoryChanged($outing, $user);
                }

                return $outing;
            });

            $outing->load(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed']);

            return $this->successResponse(
                new OutingResource($outing),
                $this->getMessage('Success'),
                200
            );
        } catch (\DomainException $e) {
            return $this->errorResponse(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function delete(OutingDeleteRequest $request, $id)
    {
        try {
            $outing = Outing::findOrFail($id);
            $outing->delete();

            $outing->load(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed']);

            return $this->successResponse(
                new OutingResource($outing),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function restore(OutingRestoreRequest $request, $id)
    {
        try {
            $outing = Outing::withTrashed()->findOrFail($id);
            $outing->restore();

            $outing->load(['territory:id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at', 'territory.congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'auxiliary:id,first_name,middle_name,last_name,second_last_name', 'host:id,first_name,middle_name,last_name,second_last_name,address,latitude,longitude', 'blocks:id,code', 'record:id,outing_id,performed_on,completed']);

            return $this->successResponse(
                new OutingResource($outing),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Territorios con más tiempo sin trabajar, para sugerir a dónde ir. */
    public function suggestions(OutingSuggestionsRequest $request)
    {
        try {
            $territories = Territory::orderByRaw('last_worked_at is not null, last_worked_at asc')->limit(10)->get();
            $stats = $this->service->statsFor($territories);

            return $this->successResponse($territories->map(fn ($t) => [
                'id' => $t->id, 'number' => $t->number, 'name' => $t->name, 'color' => $t->color, 'status' => $t->status,
                'last_worked_at' => $t->last_worked_at?->toDateString(),
                'days_since' => $t->last_worked_at ? (int) $t->last_worked_at->copy()->startOfDay()->diffInDays(now()->startOfDay()) : null,
                'progress' => $stats[$t->id]['progress'], 'pending_blocks' => $stats[$t->id]['pending_blocks'] + $stats[$t->id]['partial_blocks'],
            ])->values(), $this->getMessage('Success'), 200);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Manzanas del territorio que aún faltan en el ciclo abierto (para asignar la próxima salida solo a lo pendiente). */
    public function pendingBlocks(OutingPendingBlocksRequest $request, $territory)
    {
        try {
            $territory = Territory::findOrFail($territory);
            $blocks = $this->service->blocksWithStatus($territory, false)->where('cycle_status', '!=', 'complete')->values();

            return $this->successResponse($blocks->map(fn ($b) => ['id' => $b->id, 'code' => $b->code, 'cycle_status' => $b->cycle_status, 'neighborhood' => $b->neighborhood?->name]), $this->getMessage('Success'), 200);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** El capitán registra lo trabajado en la salida. */
    public function record(OutingRecordRequest $request, $id)
    {
        try {
            $outing = Outing::findOrFail($id);
            $user = $request->user();
            $mine = $user->person_id && in_array($user->person_id, [$outing->captain_id, $outing->auxiliary_id], true);
            if (! $mine && ! in_array('outings.update', app(PermissionService::class)->names($user), true)) {
                throw new \DomainException('Solo el capitán o el auxiliar de la salida puede registrar lo trabajado.');
            }

            $data = $request->validated();
            $data['outing_id'] = $outing->id;
            $record = $this->service->record($data, $user);

            $record->load(['territory:id,number,name,color', 'captain:id,first_name,middle_name,last_name,second_last_name', 'blocks.block:id,code']);

            return $this->successResponse(
                new RecordResource($record),
                'Registro guardado.',
                201
            );
        } catch (\DomainException $e) {
            return $this->errorResponse(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }
}
