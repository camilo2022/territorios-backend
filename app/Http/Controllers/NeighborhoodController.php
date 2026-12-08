<?php

namespace App\Http\Controllers;

use App\Http\Requests\Neighborhood\NeighborhoodAllRequest;
use App\Http\Requests\Neighborhood\NeighborhoodDeleteRequest;
use App\Http\Requests\Neighborhood\NeighborhoodFindRequest;
use App\Http\Requests\Neighborhood\NeighborhoodMapRequest;
use App\Http\Requests\Neighborhood\NeighborhoodOsmBlocksRequest;
use App\Http\Requests\Neighborhood\NeighborhoodRestoreRequest;
use App\Http\Requests\Neighborhood\NeighborhoodStoreRequest;
use App\Http\Requests\Neighborhood\NeighborhoodUpdateRequest;
use App\Http\Resources\Location\NeighborhoodCollection;
use App\Http\Resources\Location\NeighborhoodResource;
use App\Models\Block;
use App\Models\Neighborhood;
use App\Services\Osm\OsmBlockImporter;
use App\Services\TerritoryService;
use App\Support\Congregations;
use App\Support\Geo;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/**
 * Barrios de una ciudad (filtro city_id). Cada barrio tiene su catálogo de manzanas (mapa, OSM, dibujo, GeoJSON)
 * y se asigna a una congregación desde el detalle de la congregación. Un usuario con congregación solo ve sus barrios;
 * si crea uno, queda asignado a su congregación.
 */
class NeighborhoodController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    public function all(NeighborhoodAllRequest $request)
    {
        try {
            $neighborhoods = Neighborhood::with(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->withCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories'])
                ->when($request->filled('city_id'), fn ($query) => $query->where('city_id', $request->input('city_id')))
                ->when($request->filled('congregation_id'), fn ($query) => $query->whereHas('congregations', fn ($c) => $c->where('congregations.id', $request->integer('congregation_id'))))
                ->when($request->boolean('unassigned'), fn ($query) => $query->whereDoesntHave('congregations'))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $neighborhoods = $neighborhoods->paginate($request->integer('per_page', max($neighborhoods->count(), 1)));

            return $this->successResponse(
                new NeighborhoodCollection($neighborhoods),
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

    public function find(NeighborhoodFindRequest $request, $id)
    {
        try {
            $neighborhood = Neighborhood::with(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->withCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new NeighborhoodResource($neighborhood),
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

    public function store(NeighborhoodStoreRequest $request)
    {
        try {
            $neighborhood = DB::transaction(function () use ($request) {
                $neighborhood = new Neighborhood();
                $neighborhood->city_id = $request->input('city_id');
                $neighborhood->name = $request->input('name');
                $neighborhood->notes = $request->input('notes');
                if ($request->has('geometry')) {
                    $neighborhood->geometry = Geo::normalize($request->input('geometry'));
                    [$neighborhood->center_lat, $neighborhood->center_lng] = Geo::centroid($neighborhood->geometry) ?? [null, null];
                }
                $neighborhood->color = $request->input('color') ?? '#64748b';
                $neighborhood->save();

                // Un usuario con congregación que crea un barrio lo deja asignado a su congregación
                $own = Congregations::ids() ? Congregations::resolve($request->input('congregation_id')) : null;
                if ($own && ! $neighborhood->congregations()->exists()) {
                    $neighborhood->congregations()->attach($own);
                }

                return $neighborhood;
            });

            $neighborhood->load(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->loadCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories']);

            return $this->successResponse(
                new NeighborhoodResource($neighborhood),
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

    public function update(NeighborhoodUpdateRequest $request, $id)
    {
        try {
            $neighborhood = DB::transaction(function () use ($request, $id) {
                $neighborhood = Neighborhood::findOrFail($id);
                $neighborhood->city_id = $request->input('city_id');
                $neighborhood->name = $request->input('name');
                $neighborhood->notes = $request->input('notes');
                if ($request->has('geometry')) {
                    $geometry = Geo::normalize($request->input('geometry'));
                    if ($geometry) { // sin contorno nuevo se conserva el que tenía
                        $neighborhood->geometry = $geometry;
                        [$neighborhood->center_lat, $neighborhood->center_lng] = Geo::centroid($geometry) ?? [$neighborhood->center_lat, $neighborhood->center_lng];
                    }
                }
                $neighborhood->color = $request->input('color') ?? $neighborhood->color ?? '#64748b';
                $neighborhood->save();

                // Un usuario con congregación que crea un barrio lo deja asignado a su congregación
                $own = Congregations::ids() ? Congregations::resolve($request->input('congregation_id')) : null;
                if ($own && ! $neighborhood->congregations()->exists()) {
                    $neighborhood->congregations()->attach($own);
                }

                return $neighborhood;
            });

            $neighborhood->load(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->loadCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories']);

            return $this->successResponse(
                new NeighborhoodResource($neighborhood),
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

    public function delete(NeighborhoodDeleteRequest $request, $id)
    {
        try {
            $neighborhood = Neighborhood::findOrFail($id);
            $neighborhood->delete();

            $neighborhood->load(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->loadCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories']);

            return $this->successResponse(
                new NeighborhoodResource($neighborhood),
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

    public function restore(NeighborhoodRestoreRequest $request, $id)
    {
        try {
            $neighborhood = Neighborhood::withTrashed()->findOrFail($id);
            $neighborhood->restore();

            $neighborhood->load(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->loadCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories']);

            return $this->successResponse(
                new NeighborhoodResource($neighborhood),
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
     * Manzanas reales desde OpenStreetMap. Con `preview` solo devuelve lo encontrado (las que ya existen vienen con
     * `exists: true`); sin él crea las nuevas (todas o las de `refs`) como manzanas libres del barrio.
     */
    public function osmBlocks(NeighborhoodOsmBlocksRequest $request, OsmBlockImporter $importer, $id)
    {
        try {
            $hood = Neighborhood::findOrFail($id);
            $bbox = Geo::bbox($request->input('bbox'));
            $opts = ['inset' => $request->input('inset', 5.0), 'include_service' => $request->boolean('include_service'), 'prefix' => $request->input('prefix', 'MZ')];
            @set_time_limit(100);

            if ($request->boolean('preview')) {
                return $this->successResponse($importer->preview($hood, $bbox, $opts), $this->getMessage('Success'), 200);
            }
            $result = $importer->import($hood, $bbox, $request->input('refs'), $opts) + ['attribution' => OsmBlockImporter::ATTRIBUTION];

            return $this->successResponse($result, $result['created'] ? "Se crearon {$result['created']} manzanas." : 'No había manzanas nuevas para guardar.', 200);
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

    /**
     * Manzanas del barrio en GeoJSON. Las libres se pueden escoger; las que ya pertenecen a un territorio vienen con
     * `assigned: true` y los datos de ese territorio (el mapa las muestra con su color o bloqueadas).
     */
    public function map(NeighborhoodMapRequest $request, $id)
    {
        try {
            $hood = Neighborhood::with(['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'])->withCount(['blocks', 'blocks as free_blocks_count' => fn ($query) => $query->whereNull('territory_id'), 'territories'])->findOrFail($id);
            $bbox = Geo::bbox($request->query('bbox'));
            $blocks = Block::where('neighborhood_id', $hood->id)->with('territory:id,number,name,color')
                ->when($bbox, fn ($q) => $q->whereBetween('center_lat', [$bbox[0], $bbox[2]])->whereBetween('center_lng', [$bbox[1], $bbox[3]]))
                ->orderBy('sort_order')->orderBy('code')->get();
            $states = $this->service->blockStates($blocks->pluck('territory_id'));
            $features = $blocks->map(fn ($b) => Geo::feature($b->geometry, [
                'id' => $b->id, 'code' => $b->code, 'assigned' => (bool) $b->territory_id, 'neighborhood_id' => $b->neighborhood_id, 'congregation_id' => $b->congregation_id,
                'territory_id' => $b->territory_id, 'territory_number' => $b->territory?->number,
                'territory_name' => $b->territory?->name, 'territory_color' => $b->territory?->color,
                'map_status' => $b->territory_id ? $this->service->mapStatus($b->last_worked_at, $states[$b->id] ?? null) : 'free',
                'last_worked_at' => $b->last_worked_at?->toDateString(), 'source' => $b->source,
                'center' => [$b->center_lat, $b->center_lng],
            ]))->filter()->values();

            return $this->successResponse([
                'neighborhood' => (new NeighborhoodResource($hood))->resolve()['neighborhood'] + ['geometry' => $hood->geometry],
                'blocks' => ['type' => 'FeatureCollection', 'features' => $features],
            ], $this->getMessage('Success'), 200);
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
