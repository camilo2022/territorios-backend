<?php

namespace App\Http\Controllers;

use App\Http\Requests\Territory\StoreTerritoryRequest;
use App\Http\Requests\Territory\TerritoryBlocksRequest;
use App\Http\Requests\Territory\UpdateTerritoryRequest;

use App\Models\PreachingRecord;
use App\Models\Territory;
use App\Models\Block;
use App\Models\Neighborhood;
use App\Models\Outing;
use App\Services\NotificationService;
use App\Support\Congregations;
use App\Services\GeoImportService;
use App\Services\TerritoryBlocks;
use App\Services\TerritoryService;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TerritoryController extends CrudController
{
    protected string $model = Territory::class;
    protected array $with = ['neighborhood:id,name,city_id', 'congregation:id,name'];
    protected array $search = ['number', 'name', 'neighborhood.name'];
    protected array $sortable = ['id', 'number', 'name', 'last_worked_at', 'status', 'created_at'];
    protected array $filters = ['congregation_id', 'neighborhood_id', 'status'];
    protected array $requests = ['store' => StoreTerritoryRequest::class, 'update' => UpdateTerritoryRequest::class];

    public function __construct(private TerritoryService $service)
    {
    }

    protected function labels(): array
    {
        return ['number' => 'Número', 'name' => 'Nombre', 'color' => 'Color', 'congregation_id' => 'Congregación', 'notes' => 'Notas', 'block_ids' => 'Manzanas'];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        unset($data['congregation_id']);
        if (! $model) {
            $data['congregation_id'] = Congregations::resolve($request->input('congregation_id'));
        }
        $data['color'] = $data['color'] ?? $model?->color ?? '#1857b6';

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if (array_key_exists('block_ids', $data) && $data['block_ids'] !== null) {
            TerritoryBlocks::sync($model, $data['block_ids']);
        }
        if ($model->wasRecentlyCreated) {
            app(NotificationService::class)->territoryCreated($model->load('neighborhood'), count($data['block_ids'] ?? []), $request->user());
        }
    }

    /** Cambia solo las manzanas del subterritorio (el mapa de selección). Cada manzana solo puede estar en un subterritorio. */
    public function blocks(TerritoryBlocksRequest $request, $id)
    {
        try {
            $data = $request->validated();
            $territory = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $data) {
                $territory = Territory::findOrFail($id);
                TerritoryBlocks::sync($territory, $data['block_ids']);

                return $territory;
            });

            return $this->successResponse($this->present($territory->fresh($this->with)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    protected function presentMany($rows)
    {
        $stats = $this->service->statsFor($rows);

        return $rows->map(function (Territory $t) use ($stats) {
            return $this->shape($t, $stats[$t->id]);
        })->values();
    }

    protected function present(Model $model): mixed
    {
        return $this->shape($model, $this->service->statsFor(collect([$model]))[$model->id]);
    }

    private function shape(Territory $t, array $stats): array
    {
        $arr = $t->toArray() + $stats;
        $arr['map_status'] = $this->service->mapStatus($t->last_worked_at, $stats['partial_blocks'] ? 'partial' : null);
        if (! request()->boolean('with_geometry')) {
            unset($arr['geometry']);
        }

        return $arr;
    }

    public function find(Request $request, $id)
    {
        try {
            $territory = Territory::with($this->with)->withTrashed()->findOrFail($id);
            $data = $this->present($territory);
            $last = PreachingRecord::with('captain:id,name')->where('territory_id', $id)->latest('performed_on')->latest('id')->first();
            $data['last_record'] = $last ? ['id' => $last->id, 'performed_on' => $last->performed_on->toDateString(), 'completed' => $last->completed, 'captain' => $last->captain?->name] : null;
            $data['blocks'] = $territory->blocks()->get(['id', 'code', 'neighborhood_id', 'last_worked_at'])->map(fn ($b) => ['id' => $b->id, 'code' => $b->code, 'last_worked_at' => $b->last_worked_at?->toDateString()]);
            $data['next_outing'] = Outing::with('captain:id,name')->where('territory_id', $territory->id)->where('status', 'scheduled')->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at')->first(['id', 'scheduled_at', 'captain_id']);

            return $this->successResponse($data);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Mapa general: todos los territorios como FeatureCollection, con el color lógico por estado. */
    public function map(Request $request)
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

            return $this->successResponse(['type' => 'FeatureCollection', 'features' => $features]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Mapa de un territorio: su contorno y sus manzanas (GeoJSON) con avance y estado de cada una. */
    public function mapOne(Request $request, $id)
    {
        try {
            $territory = Territory::findOrFail($id);
            $stats = $this->service->statsFor(collect([$territory]))[$id];
            $blocks = $this->service->blocksWithStatus($territory);
            $features = $blocks->map(fn ($b) => Geo::feature($b->geometry, [
                'kind' => 'block', 'id' => $b->id, 'code' => $b->code, 'source' => $b->source, 'neighborhood' => $b->neighborhood?->name, 'notes' => $b->notes,
                'cycle_status' => $b->cycle_status, 'map_status' => $b->map_status, 'last_worked_at' => $b->last_worked_at?->toDateString(),
                'center' => [$b->center_lat, $b->center_lng],
            ]))->filter()->values();

            return $this->successResponse([
                'territory' => $this->shape($territory, $stats) + ['geometry' => $territory->geometry],
                'blocks' => ['type' => 'FeatureCollection', 'features' => $features],
                'without_geometry' => $blocks->whereNull('geometry')->pluck('code')->values(),
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Historial: cada registro con sus manzanas y los ciclos cerrados. */
    public function history(Request $request, $id)
    {
        try {
            $territory = Territory::findOrFail($id);
            $records = PreachingRecord::with(['captain:id,name', 'blocks.block:id,code'])
                ->where('territory_id', $id)->orderByDesc('performed_on')->orderByDesc('id')->limit(100)->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'performed_on' => $r->performed_on->toDateString(), 'completed' => $r->completed,
                    'captain' => $r->captain?->name, 'participants' => $r->participants, 'duration_minutes' => $r->duration_minutes,
                    'observations' => $r->observations, 'cycle_id' => $r->cycle_id,
                    'blocks' => $r->blocks->map(fn ($b) => ['block_id' => $b->block_id, 'code' => $b->block?->code, 'status' => $b->status, 'note' => $b->note]),
                ]);

            return $this->successResponse([
                'territory' => ['id' => $territory->id, 'number' => $territory->number, 'name' => $territory->name],
                'cycles' => $territory->cycles()->orderByDesc('id')->get(['id', 'started_at', 'ended_at']),
                'records' => $records,
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Importa un FeatureCollection (geojson.io, Google My Maps convertido a GeoJSON...). */
    public function import(Request $request, GeoImportService $importer)
    {
        try {
            $data = $request->validate(['geojson' => ['required'], 'neighborhood_id' => ['required', \App\Support\Scope::exists('neighborhoods')]], [], ['geojson' => 'GeoJSON', 'neighborhood_id' => 'Barrio']);
            $collection = is_string($data['geojson']) ? json_decode($data['geojson'], true) : $data['geojson'];
            if (! is_array($collection) || ($collection['type'] ?? null) !== 'FeatureCollection' || ! is_array($collection['features'] ?? null)) {
                throw new \DomainException('El archivo debe ser un GeoJSON de tipo FeatureCollection.');
            }

            return $this->successResponse($importer->import($collection, Neighborhood::findOrFail($data['neighborhood_id'])), 'Importación completada.');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
