<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Neighborhood;
use App\Rules\GeoJson;
use App\Services\Osm\OsmBlockImporter;
use App\Services\TerritoryService;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Barrios de una ciudad (filtro city_id). Cada barrio tiene su catálogo de manzanas (mapa, OSM, dibujo, GeoJSON)
 * y se asigna a una congregación desde el detalle de la congregación. Un usuario con congregación solo ve sus barrios;
 * si crea uno, queda asignado a su congregación.
 */
class NeighborhoodController extends CrudController
{
    protected string $model = Neighborhood::class;
    protected array $with = ['city:id,name,department_id,latitude,longitude', 'city.department:id,name,country_id', 'city.department.country:id,name', 'congregations:id,name'];
    protected array $search = ['name', 'city.name'];
    protected array $sortable = ['id', 'name', 'created_at'];
    protected array $filters = ['city_id'];

    public function __construct(private TerritoryService $service)
    {
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount(['blocks', 'blocks as free_blocks_count' => fn ($q) => $q->whereNull('territory_id')])
            ->when($request->filled('congregation_id'), fn ($q) => $q->whereHas('congregations', fn ($c) => $c->where('congregations.id', $request->integer('congregation_id'))))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereDoesntHave('congregations'));
    }

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'city_id' => 'Ciudad', 'color' => 'Color', 'geometry' => 'Contorno', 'notes' => 'Notas'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'city_id' => ['required', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:150', Rule::unique('neighborhoods', 'name')->where('city_id', request('city_id', $model?->city_id))->whereNull('deleted_at')->ignore($model?->id)],
            'color' => ['nullable', new \App\Rules\HexColor],
            'geometry' => ['nullable', new GeoJson(['Polygon', 'MultiPolygon'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        if (array_key_exists('geometry', $data)) {
            $data['geometry'] = Geo::normalize($data['geometry']);
            [$data['center_lat'], $data['center_lng']] = Geo::centroid($data['geometry']) ?? [$model?->center_lat, $model?->center_lng];
            if (! $data['geometry'] && $model) {
                unset($data['geometry']); // sin contorno nuevo se conserva el que tenía
            }
        }
        $data['color'] = $data['color'] ?? $model?->color ?? '#64748b';

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        $own = \App\Support\Congregations::ids() ? \App\Support\Congregations::resolve($request->input('congregation_id')) : null;
        if ($own && ! $model->congregations()->exists()) {
            $model->congregations()->attach($own);
        }
    }

    protected function present(Model $model): mixed
    {
        $arr = $model->toArray();
        $arr['congregation'] = $model->congregations->first()?->only(['id', 'name']);
        unset($arr['congregations']);
        $arr['territories_count'] = \App\Models\Territory::where('neighborhood_id', $model->id)->count();
        if (! request()->boolean('with_geometry')) {
            unset($arr['geometry']);
        }

        return $arr;
    }

    /**
     * Manzanas reales desde OpenStreetMap. Con `preview` solo devuelve lo encontrado (las que ya existen vienen con
     * `exists: true`); sin él crea las nuevas (todas o las de `refs`) como manzanas libres del barrio.
     */
    public function osmBlocks(Request $request, OsmBlockImporter $importer, $id)
    {
        try {
            $data = $request->validate([
                'bbox' => ['nullable', 'array', 'size:4'], 'bbox.*' => ['numeric'],
                'preview' => ['nullable', 'boolean'],
                'refs' => ['nullable', 'array', 'max:2000'], 'refs.*' => ['string', 'max:32'],
                'inset' => ['nullable', 'numeric', 'min:0', 'max:10'],
                'include_service' => ['nullable', 'boolean'],
                'prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            ], [], ['bbox' => 'Área', 'refs' => 'Manzanas', 'inset' => 'Separación', 'prefix' => 'Prefijo']);
            $hood = Neighborhood::findOrFail($id);
            $bbox = Geo::bbox($data['bbox'] ?? null);
            $opts = ['inset' => $data['inset'] ?? 5.0, 'include_service' => (bool) ($data['include_service'] ?? false), 'prefix' => $data['prefix'] ?? 'MZ'];
            @set_time_limit(100);

            if ($request->boolean('preview')) {
                return $this->successResponse($importer->preview($hood, $bbox, $opts));
            }
            $result = $importer->import($hood, $bbox, $data['refs'] ?? null, $opts) + ['attribution' => OsmBlockImporter::ATTRIBUTION];

            return $this->successResponse($result, $result['created'] ? "Se crearon {$result['created']} manzanas." : 'No había manzanas nuevas para guardar.');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /**
     * Manzanas del barrio en GeoJSON. Las libres se pueden escoger; las que ya pertenecen a un territorio vienen con
     * `assigned: true` y los datos de ese territorio (el mapa las muestra con su color o bloqueadas).
     */
    public function map(Request $request, $id)
    {
        try {
            $hood = $this->query($request)->findOrFail($id);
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
                'neighborhood' => $this->present($hood) + ['geometry' => $hood->geometry],
                'blocks' => ['type' => 'FeatureCollection', 'features' => $features],
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
