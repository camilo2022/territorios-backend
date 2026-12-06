<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Territory;
use App\Rules\GeoJson;
use App\Services\TerritoryService;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlockController extends CrudController
{
    protected string $model = Block::class;
    protected array $with = ['territory:id,number,name,color', 'neighborhood:id,name,city_id'];
    protected array $search = ['code', 'neighborhood.name', 'territory.number'];
    protected array $sortable = ['id', 'code', 'sort_order', 'last_worked_at', 'created_at'];
    protected array $filters = ['territory_id', 'neighborhood_id'];

    public function __construct(private TerritoryService $service)
    {
    }

    protected function labels(): array
    {
        return ['neighborhood_id' => 'Barrio', 'code' => 'Código', 'geometry' => 'Polígono', 'sort_order' => 'Orden', 'notes' => 'Notas'];
    }

    /** La manzana se crea o edita en su barrio; el territorio se escoge desde el territorio (1 a 5 manzanas contiguas). */
    protected function rules(?Model $model): array
    {
        $hood = request('neighborhood_id', $model?->neighborhood_id);

        return [
            'neighborhood_id' => ['required', \App\Support\Scope::exists('neighborhoods')],
            'code' => ['required', 'string', 'max:30', Rule::unique('blocks', 'code')->where('neighborhood_id', $hood)->ignore($model?->id)],
            'geometry' => ['nullable', new GeoJson(['Polygon', 'MultiPolygon'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        if ($model && $model->territory_id && (int) $data['neighborhood_id'] !== $model->neighborhood_id) {
            throw new \DomainException('La manzana está en un territorio: quítala de allí antes de cambiarla de barrio.');
        }
        if (array_key_exists('geometry', $data)) {
            $data['geometry'] = Geo::normalize($data['geometry']);
            [$data['center_lat'], $data['center_lng']] = Geo::centroid($data['geometry']) ?? [null, null];
        }
        $data['sort_order'] = $data['sort_order'] ?? $model?->sort_order ?? 0;

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if ($model->territory_id) {
            \App\Services\TerritoryBlocks::refreshGeometry($model->territory);
        }
    }

    /**
     * Mapa general por manzanas: cada manzana con su color lógico (map_status: recent/stale/pending, o free si no está
     * en ningún territorio) y los datos de su territorio. Filtros: congregation_id (manzanas de esa congregación;
     * un usuario con congregación siempre ve la suya), neighborhood_id, territory_id y bbox=S,W,N,E (por el centro).
     */
    public function map(Request $request)
    {
        try {
            $bbox = Geo::bbox($request->query('bbox'));
            $congregation = \App\Support\Congregations::resolve($request->query('congregation_id'));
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

            return $this->successResponse(['type' => 'FeatureCollection', 'features' => $features]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    protected function presentMany($rows)
    {
        // Con un territorio filtrado se agrega el estado de cada manzana en su ciclo abierto
        $territory = request()->filled('territory_id') ? Territory::find(request('territory_id')) : null;
        $states = $territory ? $this->service->cycleBlockStates($territory->openCycle()?->id) : [];

        return $rows->map(function (Block $b) use ($territory, $states) {
            if ($territory) {
                $state = $states[$b->id] ?? 'pending';
                $b->setAttribute('cycle_status', $state);
                $b->setAttribute('map_status', $this->service->mapStatus($b->last_worked_at, $state));
            }

            return $this->present($b);
        })->values();
    }

    protected function present(Model $model): mixed
    {
        if (! request()->boolean('with_geometry')) {
            $model->makeHidden('geometry');
        }

        return $model;
    }
}
