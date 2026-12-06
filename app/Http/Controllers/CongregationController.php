<?php

namespace App\Http\Controllers;

use App\Http\Requests\Congregation\AssignNeighborhoodRequest;
use App\Http\Requests\Congregation\StoreCongregationRequest;
use App\Http\Requests\Congregation\UpdateCongregationRequest;
use App\Models\Block;
use App\Models\Congregation;
use App\Models\Neighborhood;
use App\Models\Territory;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Congregations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Congregaciones: nombre y ciudad (el departamento y el país salen de la ciudad). Dentro de cada una se gestionan sus
 * barrios asignados (su "territorio asignado"), sus usuarios y sus territorios. Crear congregaciones es de la
 * administración global; un usuario con congregaciones solo ve y edita las suyas. Un barrio puede asignarse a
 * varias congregaciones (pivote polimórfico model_has_congregations).
 */
class CongregationController extends CrudController
{
    protected string $model = Congregation::class;
    protected array $with = ['city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'];
    protected array $search = ['name', 'city.name'];
    protected array $sortable = ['id', 'name', 'created_at'];
    protected array $requests = ['store' => StoreCongregationRequest::class, 'update' => UpdateCongregationRequest::class];

    public function __construct(private NotificationService $notifications)
    {
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->withCount(['neighborhoods', 'users', 'territories']);
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        if (! $model && Congregations::ids()) {
            throw new \DomainException('Solo la administración global puede crear congregaciones.');
        }

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if (array_key_exists('user_ids', $data) && $data['user_ids'] !== null) {
            $this->syncUsers($model, $data['user_ids']);
        }
        if ($model->wasRecentlyCreated || $model->wasChanged(['name', 'city_id'])) {
            $this->notifications->congregationSaved($model->load('city'), $model->wasRecentlyCreated, $request->user());
        }
    }

    /** Detalle: ciudad con departamento y país, barrios asignados (con sus manzanas) y usuarios asociados. */
    public function find(Request $request, $id)
    {
        try {
            $c = $this->query($request)->withTrashed()->findOrFail($id);
            $data = $c->toArray();
            // Barrios asignados: todo o parte (partial); blocks_count = manzanas de ESTA congregación en el barrio
            $partial = Congregations::pivot('neighborhood')->where('congregation_id', $c->id)->pluck('partial', 'model_id');
            $mine = fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')->where('congregation_id', $c->id);
            $data['neighborhoods'] = Neighborhood::withoutGlobalScopes()->whereNull('neighborhoods.deleted_at')
                ->whereIn('id', $partial->keys())
                ->with('city:id,name')
                ->withCount(['blocks as total_blocks_count' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at'),
                    'blocks' => $mine, 'blocks as free_blocks_count' => fn ($q) => $mine($q)->whereNull('territory_id')])
                ->orderBy('name')->get(['id', 'name', 'city_id', 'color', 'center_lat', 'center_lng', 'notes'])
                ->each(fn ($n) => $n->setAttribute('partial', (bool) $partial[$n->id]));
            $data['users'] = $c->users()->orderBy('name')->get(['users.id', 'users.name', 'users.username', 'users.active'])->makeHidden('pivot');
            $data['territories_count'] = Territory::withoutGlobalScopes()->whereNull('deleted_at')->where('congregation_id', $c->id)->count();
            $data['blocks_count'] = $data['neighborhoods']->sum('blocks_count');
            $data['free_blocks_count'] = $data['neighborhoods']->sum('free_blocks_count');

            return $this->successResponse($data);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** PUT /congregations/users/{id} {user_ids}: usuarios asociados. */
    public function users(Request $request, $id)
    {
        try {
            $data = $request->validate(['user_ids' => ['present', 'array'], 'user_ids.*' => ['integer', 'exists:users,id']], [], ['user_ids' => 'Usuarios']);
            $c = $this->query($request)->findOrFail($id);
            DB::transaction(fn () => $this->syncUsers($c, $data['user_ids']));

            return $this->find($request, $c->id);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Barrios que se pueden asignar a la congregación (filtros: search, city_id). Un barrio puede estar en varias congregaciones. */
    public function neighborhoodOptions(Request $request, $id)
    {
        try {
            $c = $this->query($request)->findOrFail($id);
            $mine = Congregations::pivot('neighborhood')->where('congregation_id', $c->id)->pluck('model_id')->all();
            $rows = Neighborhood::withoutGlobalScopes()->whereNull('deleted_at')->with(['city:id,name', 'congregations:id,name'])
                ->when($request->filled('city_id'), fn ($q) => $q->where('city_id', $request->integer('city_id')))
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
                ->withCount(['blocks' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')])
                ->orderByRaw('city_id = ? desc', [$c->city_id])->orderBy('name')->limit(300)->get(['id', 'name', 'city_id'])
                ->map(fn ($n) => ['id' => $n->id, 'name' => $n->name, 'city' => $n->city?->name, 'blocks_count' => $n->blocks_count,
                    'assigned' => in_array($n->id, $mine), 'congregations' => $n->congregations->pluck('name')->values()]);

            return $this->successResponse($rows);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /**
     * POST /congregations/assign_neighborhood/{id} {neighborhood_id, mode: all|partial, block_ids?}: asigna el barrio
     * entero o solo las manzanas escogidas (las validaciones están en AssignNeighborhoodRequest). Las manzanas de la
     * congregación en ese barrio que no se escogieron quedan libres.
     */
    public function assignNeighborhood(AssignNeighborhoodRequest $request, $id)
    {
        try {
            $c = $this->query($request)->findOrFail($id);
            $data = $request->validated();
            DB::transaction(function () use ($c, $data, $request) {
                $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $data['neighborhood_id']);
                $chosen = $data['mode'] === 'all'
                    ? (clone $blocks)->where(fn ($q) => $q->whereNull('congregation_id')->orWhere('congregation_id', $c->id))->pluck('id')
                    : collect($data['block_ids']);
                (clone $blocks)->where('congregation_id', $c->id)->whereNotIn('id', $chosen)->update(['congregation_id' => null]);
                Block::withoutGlobalScopes()->whereIn('id', $chosen)->update(['congregation_id' => $c->id]);
                $isNew = ! $c->neighborhoods()->where('neighborhoods.id', $data['neighborhood_id'])->exists();
                $c->neighborhoods()->syncWithoutDetaching([$data['neighborhood_id'] => ['partial' => $data['mode'] === 'partial']]);
                $name = Neighborhood::withoutGlobalScopes()->find($data['neighborhood_id'])->name;
                if ($isNew) {
                    $this->notifications->neighborhoodsAssigned($c, [$name.($data['mode'] === 'partial' ? ' ('.$chosen->count().' manzanas)' : '')], $request->user());
                }
            });

            return $this->find($request, $c->id);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** DELETE /congregations/unassign_neighborhood/{id}?neighborhood_id=: quita el barrio y suelta sus manzanas (si no están en territorios). */
    public function unassignNeighborhood(Request $request, $id)
    {
        try {
            $c = $this->query($request)->findOrFail($id);
            $hood = (int) $request->input('neighborhood_id');
            $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $hood)->where('congregation_id', $c->id);
            if ((clone $blocks)->whereNotNull('territory_id')->exists()) {
                return $this->errorResponse(['message' => 'No se puede quitar un barrio con manzanas en territorios de la congregación: quita primero esas manzanas de sus territorios.'], 422);
            }
            DB::transaction(function () use ($c, $hood, $blocks) {
                $blocks->update(['congregation_id' => null]);
                $c->neighborhoods()->detach($hood);
            });

            return $this->find($request, $c->id);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    private function syncUsers(Congregation $c, array $ids): void
    {
        $c->users()->sync(array_values(array_unique(array_map('intval', $ids))));
        Congregations::forget();
    }
}
