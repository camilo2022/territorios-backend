<?php

namespace App\Http\Controllers;

use App\Http\Requests\Block\BlockAllRequest;
use App\Http\Requests\Block\BlockDeleteRequest;
use App\Http\Requests\Block\BlockFindRequest;
use App\Http\Requests\Block\BlockMapRequest;
use App\Http\Requests\Block\BlockRestoreRequest;
use App\Http\Requests\Block\BlockStoreRequest;
use App\Http\Requests\Block\BlockUpdateRequest;
use App\Http\Resources\Block\BlockCollection;
use App\Http\Resources\Block\BlockResource;
use App\Models\Block;
use App\Models\Territory;
use App\Services\TerritoryBlocks;
use App\Services\TerritoryService;
use App\Support\Congregations;
use App\Support\Geo;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Manzanas de un barrio; opcionalmente dentro de un territorio. */
class BlockController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    public function all(BlockAllRequest $request)
    {
        try {
            $blocks = Block::with(['territory:id,number,name,color', 'neighborhood:id,name,city_id'])
                ->when($request->filled('territory_id'), fn ($query) => $query->where('territory_id', $request->input('territory_id')))
                ->when($request->filled('neighborhood_id'), fn ($query) => $query->where('neighborhood_id', $request->input('neighborhood_id')))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $blocks = $blocks->paginate($request->integer('per_page', max($blocks->count(), 1)));

            // Con un territorio filtrado se agrega el estado de cada manzana en su ciclo abierto
            $territory = $request->filled('territory_id') ? Territory::find($request->input('territory_id')) : null;
            if ($territory) {
                $states = $this->service->cycleBlockStates($territory->openCycle()?->id);
                foreach ($blocks->items() as $block) {
                    $state = $states[$block->id] ?? 'pending';
                    $block->setAttribute('cycle_status', $state);
                    $block->setAttribute('map_status', $this->service->mapStatus($block->last_worked_at, $state));
                }
            }

            return $this->successResponse(
                new BlockCollection($blocks),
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

    public function find(BlockFindRequest $request, $id)
    {
        try {
            $block = Block::with(['territory:id,number,name,color', 'neighborhood:id,name,city_id'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new BlockResource($block),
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

    public function store(BlockStoreRequest $request)
    {
        try {
            $block = DB::transaction(function () use ($request) {
                $block = new Block();
                $block->neighborhood_id = $request->input('neighborhood_id');
                $block->code = $request->input('code');
                $block->notes = $request->input('notes');
                if ($request->has('geometry')) {
                    $block->geometry = Geo::normalize($request->input('geometry'));
                    [$block->center_lat, $block->center_lng] = Geo::centroid($block->geometry) ?? [null, null];
                }
                $block->sort_order = $request->input('sort_order') ?? $block->sort_order ?? 0;
                $block->save();

                if ($block->territory_id) {
                    TerritoryBlocks::refreshGeometry($block->territory);
                }

                return $block;
            });

            $block->load(['territory:id,number,name,color', 'neighborhood:id,name,city_id']);

            return $this->successResponse(
                new BlockResource($block),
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

    public function update(BlockUpdateRequest $request, $id)
    {
        try {
            $block = DB::transaction(function () use ($request, $id) {
                $block = Block::findOrFail($id);
                $block->neighborhood_id = $request->input('neighborhood_id');
                $block->code = $request->input('code');
                $block->notes = $request->input('notes');
                if ($request->has('geometry')) {
                    $block->geometry = Geo::normalize($request->input('geometry'));
                    [$block->center_lat, $block->center_lng] = Geo::centroid($block->geometry) ?? [null, null];
                }
                $block->sort_order = $request->input('sort_order') ?? $block->sort_order ?? 0;
                $block->save();

                if ($block->territory_id) {
                    TerritoryBlocks::refreshGeometry($block->territory);
                }

                return $block;
            });

            $block->load(['territory:id,number,name,color', 'neighborhood:id,name,city_id']);

            return $this->successResponse(
                new BlockResource($block),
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

    public function delete(BlockDeleteRequest $request, $id)
    {
        try {
            $block = Block::findOrFail($id);
            $block->delete();

            $block->load(['territory:id,number,name,color', 'neighborhood:id,name,city_id']);

            return $this->successResponse(
                new BlockResource($block),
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

    public function restore(BlockRestoreRequest $request, $id)
    {
        try {
            $block = Block::withTrashed()->findOrFail($id);
            $block->restore();

            $block->load(['territory:id,number,name,color', 'neighborhood:id,name,city_id']);

            return $this->successResponse(
                new BlockResource($block),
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

    /**
     * Mapa general por manzanas: cada manzana con su color lógico (map_status: recent/stale/pending, o free si no está
     * en ningún territorio) y los datos de su territorio. Filtros: congregation_id (manzanas de esa congregación;
     * un usuario con congregación siempre ve la suya), neighborhood_id, territory_id y bbox=S,W,N,E (por el centro).
     */
    public function map(BlockMapRequest $request)
    {
        try {
            $bbox = Geo::bbox($request->query('bbox'));
            $congregation = Congregations::resolve($request->query('congregation_id'));
            $blocks = Block::query()->with('territory:id,number,name,color')->whereNotNull('geometry')
                ->when($congregation, fn ($q) => $q->where('blocks.congregation_id', $congregation))
                ->when($request->filled('neighborhood_id'), fn ($q) => $q->where('neighborhood_id', (int) $request->query('neighborhood_id')))
                ->when($request->filled('territory_id'), fn ($q) => $q->where('territory_id', (int) $request->query('territory_id')))
                ->when($bbox, fn ($q) => $q->whereBetween('center_lat', [$bbox[0], $bbox[2]])->whereBetween('center_lng', [$bbox[1], $bbox[3]]))
                ->orderBy('neighborhood_id')->orderBy('sort_order')->limit(5000)
                ->get(['id', 'neighborhood_id', 'territory_id', 'code', 'source', 'geometry', 'center_lat', 'center_lng', 'last_worked_at']);
            $states = $this->service->blockStates($blocks->pluck('territory_id'));

            $features = $blocks->map(fn (Block $b) => Geo::feature($b->geometry, [
                'id' => $b->id, 'code' => $b->code, 'neighborhood_id' => $b->neighborhood_id, 'source' => $b->source,
                'map_status' => $b->territory_id ? $this->service->mapStatus($b->last_worked_at, $states[$b->id] ?? null) : 'free',
                'cycle_status' => $b->territory_id ? ($states[$b->id] ?? 'pending') : null,
                'last_worked_at' => $b->last_worked_at?->toDateString(),
                'territory_id' => $b->territory_id, 'territory_number' => $b->territory?->number,
                'territory_name' => $b->territory?->name, 'territory_color' => $b->territory?->color,
                'assigned' => (bool) $b->territory_id, 'center' => [$b->center_lat, $b->center_lng],
            ]))->filter()->values();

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
}
