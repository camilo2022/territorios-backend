<?php

namespace App\Http\Controllers;

use App\Http\Requests\Territory\TerritoryAllRequest;
use App\Http\Requests\Territory\TerritoryBlocksRequest;
use App\Http\Requests\Territory\TerritoryDeleteRequest;
use App\Http\Requests\Territory\TerritoryFindRequest;
use App\Http\Requests\Territory\TerritoryHistoryRequest;
use App\Http\Requests\Territory\TerritoryImportRequest;
use App\Http\Requests\Territory\TerritoryMapOneRequest;
use App\Http\Requests\Territory\TerritoryMapRequest;
use App\Http\Requests\Territory\TerritoryRestoreRequest;
use App\Http\Requests\Territory\TerritoryStoreRequest;
use App\Http\Requests\Territory\TerritoryUpdateRequest;
use App\Http\Resources\Territory\TerritoryCollection;
use App\Http\Resources\Territory\TerritoryResource;
use App\Models\Neighborhood;
use App\Models\Outing;
use App\Models\PreachingRecord;
use App\Models\Territory;
use App\Services\GeoImportService;
use App\Services\NotificationService;
use App\Services\TerritoryBlocks;
use App\Services\TerritoryService;
use App\Support\Congregations;
use App\Support\Geo;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

class TerritoryController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    public function all(TerritoryAllRequest $request)
    {
        try {
            $territories = Territory::with(['neighborhood:id,name,city_id', 'congregation:id,name'])
                ->when($request->filled('congregation_id'), fn ($query) => $query->where('congregation_id', $request->input('congregation_id')))
                ->when($request->filled('neighborhood_id'), fn ($query) => $query->where('neighborhood_id', $request->input('neighborhood_id')))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $territories = $territories->paginate($request->integer('per_page', max($territories->count(), 1)));

            // Avance de cada territorio (ciclo abierto)
            $stats = $this->service->statsFor(collect($territories->items()));
            foreach ($territories->items() as $territory) {
                foreach ($stats[$territory->id] as $key => $value) {
                    $territory->setAttribute($key, $value);
                }
                $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats[$territory->id]['partial_blocks'] ? 'partial' : null));
            }

            return $this->successResponse(
                new TerritoryCollection($territories),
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

    public function find(TerritoryFindRequest $request, $id)
    {
        try {
            $territory = Territory::with(['neighborhood:id,name,city_id', 'congregation:id,name'])->withTrashed()->findOrFail($id);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            $last = PreachingRecord::with('captain:id,first_name,middle_name,last_name,second_last_name')->where('territory_id', $id)->latest('performed_on')->latest('id')->first();
            $territory->setAttribute('last_record', $last ? ['id' => $last->id, 'performed_on' => $last->performed_on->toDateString(), 'completed' => $last->completed, 'captain' => $last->captain?->full_name] : null);
            $territory->setRelation('blocks', $territory->blocks()->get(['id', 'code', 'neighborhood_id', 'last_worked_at']));
            $territory->setAttribute('next_outing', Outing::with('captain:id,first_name,middle_name,last_name,second_last_name')->where('territory_id', $territory->id)->where('status', 'scheduled')->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at')->first(['id', 'scheduled_at', 'captain_id']));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    public function store(TerritoryStoreRequest $request)
    {
        try {
            $territory = DB::transaction(function () use ($request) {
                $territory = new Territory();
                $territory->congregation_id = Congregations::resolve($request->input('congregation_id'));
                $territory->number = $request->input('number');
                $territory->name = $request->input('name');
                $territory->color = $request->input('color') ?? $territory->color ?? '#1857b6';
                $territory->notes = $request->input('notes');
                $territory->save();

                if ($request->input('block_ids') !== null) {
                    TerritoryBlocks::sync($territory, $request->input('block_ids'));
                }
                if ($territory->wasRecentlyCreated) {
                    app(NotificationService::class)->territoryCreated($territory->load('neighborhood'), count($request->input('block_ids', [])), $request->user());
                }

                return $territory;
            });

            $territory->load(['neighborhood:id,name,city_id', 'congregation:id,name']);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    public function update(TerritoryUpdateRequest $request, $id)
    {
        try {
            $territory = DB::transaction(function () use ($request, $id) {
                $territory = Territory::findOrFail($id);
                $territory->number = $request->input('number');
                $territory->name = $request->input('name');
                $territory->color = $request->input('color') ?? $territory->color ?? '#1857b6';
                $territory->notes = $request->input('notes');
                $territory->save();

                if ($request->input('block_ids') !== null) {
                    TerritoryBlocks::sync($territory, $request->input('block_ids'));
                }

                return $territory;
            });

            $territory->load(['neighborhood:id,name,city_id', 'congregation:id,name']);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    public function delete(TerritoryDeleteRequest $request, $id)
    {
        try {
            $territory = Territory::findOrFail($id);
            $territory->delete();

            $territory->load(['neighborhood:id,name,city_id', 'congregation:id,name']);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    public function restore(TerritoryRestoreRequest $request, $id)
    {
        try {
            $territory = Territory::withTrashed()->findOrFail($id);
            $territory->restore();

            $territory->load(['neighborhood:id,name,city_id', 'congregation:id,name']);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    /** Cambia solo las manzanas del subterritorio (el mapa de selección). Cada manzana solo puede estar en un subterritorio. */
    public function blocks(TerritoryBlocksRequest $request, $id)
    {
        try {
            $territory = DB::transaction(function () use ($request, $id) {
                $territory = Territory::findOrFail($id);
                TerritoryBlocks::sync($territory, $request->input('block_ids'));

                return $territory;
            });

            $territory->load(['neighborhood:id,name,city_id', 'congregation:id,name']);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            return $this->successResponse(
                new TerritoryResource($territory),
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

    /** Mapa general: todos los territorios como FeatureCollection, con el color lógico por estado. */
    public function map(TerritoryMapRequest $request)
    {
        try {
            $congregation = Congregations::resolve($request->query('congregation_id'));
            $territories = Territory::query()->when($congregation, fn ($q) => $q->where('congregation_id', $congregation))->get();
            $stats = $this->service->statsFor($territories);
            $features = $territories->map(fn (Territory $t) => Geo::feature($t->geometry, [
                'id' => $t->id, 'number' => $t->number, 'name' => $t->name, 'color' => $t->color,
                'status' => $t->status, 'map_status' => $this->service->mapStatus($t->last_worked_at, $stats[$t->id]['partial_blocks'] ? 'partial' : null),
                'progress' => $stats[$t->id]['progress'], 'last_worked_at' => $t->last_worked_at?->toDateString(),
                'center' => [$t->center_lat, $t->center_lng],
            ]) ?? ['type' => 'Feature', 'geometry' => null, 'properties' => [
                'id' => $t->id, 'number' => $t->number, 'name' => $t->name, 'color' => $t->color, 'status' => $t->status,
                'map_status' => 'pending', 'progress' => $stats[$t->id]['progress'], 'center' => [$t->center_lat, $t->center_lng],
            ]])->values();

            return $this->successResponse(['type' => 'FeatureCollection', 'features' => $features], $this->getMessage('Success'), 200);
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

    /** Mapa de un territorio: su contorno y sus manzanas (GeoJSON) con avance y estado de cada una. */
    public function mapOne(TerritoryMapOneRequest $request, $id)
    {
        try {
            $territory = Territory::with(['neighborhood:id,name,city_id', 'congregation:id,name'])->findOrFail($id);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];
            foreach ($stats as $key => $value) {
                $territory->setAttribute($key, $value);
            }
            $territory->setAttribute('map_status', $this->service->mapStatus($territory->last_worked_at, $stats['partial_blocks'] ? 'partial' : null));

            $blocks = $this->service->blocksWithStatus($territory);
            $features = $blocks->map(fn ($b) => Geo::feature($b->geometry, [
                'kind' => 'block', 'id' => $b->id, 'code' => $b->code, 'source' => $b->source, 'neighborhood' => $b->neighborhood?->name, 'notes' => $b->notes,
                'cycle_status' => $b->cycle_status, 'map_status' => $b->map_status, 'last_worked_at' => $b->last_worked_at?->toDateString(),
                'center' => [$b->center_lat, $b->center_lng],
            ]))->filter()->values();

            return $this->successResponse([
                'territory' => (new TerritoryResource($territory))->resolve()['territory'] + ['geometry' => $territory->geometry],
                'blocks' => ['type' => 'FeatureCollection', 'features' => $features],
                'without_geometry' => $blocks->whereNull('geometry')->pluck('code')->values(),
            ], $this->getMessage('Success'), 200);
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

    /** Historial: cada registro con sus manzanas y los ciclos cerrados. */
    public function history(TerritoryHistoryRequest $request, $id)
    {
        try {
            $territory = Territory::findOrFail($id);
            $records = PreachingRecord::with(['captain:id,first_name,middle_name,last_name,second_last_name', 'blocks.block:id,code'])
                ->where('territory_id', $id)->orderByDesc('performed_on')->orderByDesc('id')->limit(100)->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'performed_on' => $r->performed_on->toDateString(), 'completed' => $r->completed,
                    'captain' => $r->captain?->full_name, 'participants' => $r->participants, 'duration_minutes' => $r->duration_minutes,
                    'observations' => $r->observations, 'cycle_id' => $r->cycle_id,
                    'blocks' => $r->blocks->map(fn ($b) => ['block_id' => $b->block_id, 'code' => $b->block?->code, 'status' => $b->status, 'note' => $b->note]),
                ]);

            return $this->successResponse([
                'territory' => ['id' => $territory->id, 'number' => $territory->number, 'name' => $territory->name],
                'cycles' => $territory->cycles()->orderByDesc('id')->get(['id', 'started_at', 'ended_at']),
                'records' => $records,
            ], $this->getMessage('Success'), 200);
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

    /** Importa un FeatureCollection (geojson.io, Google My Maps convertido a GeoJSON...). */
    public function import(TerritoryImportRequest $request, GeoImportService $importer)
    {
        try {
            $collection = is_string($request->input('geojson')) ? json_decode($request->input('geojson'), true) : $request->input('geojson');

            return $this->successResponse($importer->import($collection, Neighborhood::findOrFail($request->input('neighborhood_id'))), 'Importación completada.', 200);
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
