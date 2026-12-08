<?php

namespace App\Http\Controllers;

use App\Http\Requests\Congregation\CongregationAllRequest;
use App\Http\Requests\Congregation\CongregationAssignNeighborhoodRequest;
use App\Http\Requests\Congregation\CongregationDeleteRequest;
use App\Http\Requests\Congregation\CongregationFindRequest;
use App\Http\Requests\Congregation\CongregationNeighborhoodOptionsRequest;
use App\Http\Requests\Congregation\CongregationRestoreRequest;
use App\Http\Requests\Congregation\CongregationStoreRequest;
use App\Http\Requests\Congregation\CongregationUnassignNeighborhoodRequest;
use App\Http\Requests\Congregation\CongregationUpdateRequest;
use App\Http\Requests\Congregation\CongregationUsersRequest;
use App\Http\Resources\Congregation\CongregationCollection;
use App\Http\Resources\Congregation\CongregationResource;
use App\Models\Block;
use App\Models\Congregation;
use App\Models\Neighborhood;
use App\Models\Territory;
use App\Services\NotificationService;
use App\Support\Congregations;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Congregaciones: nombre y ciudad (el departamento y el país salen de la ciudad). Dentro de cada una se gestionan sus
 * barrios asignados (su "territorio asignado"), sus usuarios y sus territorios. Crear congregaciones es de la
 * administración global; un usuario con congregaciones solo ve y edita las suyas. Un barrio puede asignarse a
 * varias congregaciones (pivote polimórfico model_has_congregations).
 */
class CongregationController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private NotificationService $notifications)
    {
    }

    public function all(CongregationAllRequest $request)
    {
        try {
            $congregations = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                }, fn ($query) => $query->orderBy('name'));

            $congregations = $congregations->paginate($request->integer('per_page', max($congregations->count(), 1)));

            return $this->successResponse(
                new CongregationCollection($congregations),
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

    /** Detalle: ciudad con departamento y país, barrios asignados (con sus manzanas) y usuarios asociados. */
    public function find(CongregationFindRequest $request, $id)
    {
        try {
            $congregation = $this->detail($id);

            return $this->successResponse(
                new CongregationResource($congregation),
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

    public function store(CongregationStoreRequest $request)
    {
        try {
            if (Congregations::ids()) {
                throw new \DomainException('Solo la administración global puede crear congregaciones.');
            }

            $data = $request->validated();
            $congregation = DB::transaction(function () use ($data, $request) {
                $congregation = new Congregation();
                $congregation->fill(Arr::only($data, $congregation->getFillable()));
                $congregation->save();

                if (array_key_exists('user_ids', $data) && $data['user_ids'] !== null) {
                    $this->syncUsers($congregation, $data['user_ids']);
                }
                $this->notifications->congregationSaved($congregation->load('city'), true, $request->user());

                return $congregation;
            });

            return $this->successResponse(
                new CongregationResource(Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($congregation->id)),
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

    public function update(CongregationUpdateRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            $data = $request->validated();
            DB::transaction(function () use ($congregation, $data, $request) {
                $congregation->fill(Arr::only($data, $congregation->getFillable()));
                $congregation->save();

                if (array_key_exists('user_ids', $data) && $data['user_ids'] !== null) {
                    $this->syncUsers($congregation, $data['user_ids']);
                }
                if ($congregation->wasChanged(['name', 'city_id'])) {
                    $this->notifications->congregationSaved($congregation->load('city'), false, $request->user());
                }
            });

            return $this->successResponse(
                new CongregationResource(Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($congregation->id)),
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

    public function delete(CongregationDeleteRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            $congregation->delete();

            return $this->successResponse(
                new CongregationResource($congregation),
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

    public function restore(CongregationRestoreRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->withTrashed()->findOrFail($id);
            $congregation->restore();

            return $this->successResponse(
                new CongregationResource(Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($congregation->id)),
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

    /** PUT /congregations/users/{id} {user_ids}: usuarios asociados. Devuelve el detalle de la congregación. */
    public function users(CongregationUsersRequest $request, $id)
    {
        try {
            $data = $request->validated();
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            DB::transaction(fn () => $this->syncUsers($congregation, $data['user_ids']));

            return $this->successResponse(
                new CongregationResource($this->detail($congregation->id)),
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

    /** Barrios que se pueden asignar a la congregación (filtros: search, city_id). Un barrio puede estar en varias congregaciones. */
    public function neighborhoodOptions(CongregationNeighborhoodOptionsRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            $mine = Congregations::pivot('neighborhood')->where('congregation_id', $congregation->id)->pluck('model_id')->all();
            $rows = Neighborhood::withoutGlobalScopes()->whereNull('deleted_at')->with(['city:id,name', 'congregations:id,name'])
                ->when($request->filled('city_id'), fn ($q) => $q->where('city_id', $request->integer('city_id')))
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
                ->withCount(['blocks' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')])
                ->orderByRaw('city_id = ? desc', [$congregation->city_id])->orderBy('name')->limit(300)->get(['id', 'name', 'city_id'])
                ->map(fn ($n) => ['id' => $n->id, 'name' => $n->name, 'city' => $n->city?->name, 'blocks_count' => $n->blocks_count,
                    'assigned' => in_array($n->id, $mine), 'congregations' => $n->congregations->pluck('name')->values()]);

            return $this->successResponse(
                $rows,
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
     * POST /congregations/assign_neighborhood/{id} {neighborhood_id, mode: all|partial, block_ids?}: asigna el barrio
     * entero o solo las manzanas escogidas (las validaciones están en CongregationAssignNeighborhoodRequest). Las manzanas de la
     * congregación en ese barrio que no se escogieron quedan libres. Devuelve el detalle de la congregación.
     */
    public function assignNeighborhood(CongregationAssignNeighborhoodRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            $data = $request->validated();
            DB::transaction(function () use ($congregation, $data, $request) {
                $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $data['neighborhood_id']);
                $chosen = $data['mode'] === 'all'
                    ? (clone $blocks)->where(fn ($q) => $q->whereNull('congregation_id')->orWhere('congregation_id', $congregation->id))->pluck('id')
                    : collect($data['block_ids']);
                (clone $blocks)->where('congregation_id', $congregation->id)->whereNotIn('id', $chosen)->update(['congregation_id' => null]);
                Block::withoutGlobalScopes()->whereIn('id', $chosen)->update(['congregation_id' => $congregation->id]);
                $isNew = ! $congregation->neighborhoods()->where('neighborhoods.id', $data['neighborhood_id'])->exists();
                $congregation->neighborhoods()->syncWithoutDetaching([$data['neighborhood_id'] => ['partial' => $data['mode'] === 'partial']]);
                $name = Neighborhood::withoutGlobalScopes()->find($data['neighborhood_id'])->name;
                if ($isNew) {
                    $this->notifications->neighborhoodsAssigned($congregation, [$name.($data['mode'] === 'partial' ? ' ('.$chosen->count().' manzanas)' : '')], $request->user());
                }
            });

            return $this->successResponse(
                new CongregationResource($this->detail($congregation->id)),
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

    /** DELETE /congregations/unassign_neighborhood/{id}?neighborhood_id=: quita el barrio y suelta sus manzanas (si no están en territorios). */
    public function unassignNeighborhood(CongregationUnassignNeighborhoodRequest $request, $id)
    {
        try {
            $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->findOrFail($id);
            $hood = $request->integer('neighborhood_id');
            $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $hood)->where('congregation_id', $congregation->id);
            DB::transaction(function () use ($congregation, $hood, $blocks) {
                $blocks->update(['congregation_id' => null]);
                $congregation->neighborhoods()->detach($hood);
            });

            return $this->successResponse(
                new CongregationResource($this->detail($congregation->id)),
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

    /** Congregación con su detalle: barrios asignados (con conteos de manzanas), usuarios y totales. */
    private function detail($id): Congregation
    {
        $congregation = Congregation::with(['kingdomHall:id,name,address,latitude,longitude,neighborhood_id', 'city:id,name,department_id', 'city.department:id,name,country_id', 'city.department.country:id,name'])->withCount(['neighborhoods', 'users', 'territories'])->when(Congregations::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->withTrashed()->findOrFail($id);
        // Barrios asignados: todo o parte (partial); blocks_count = manzanas de ESTA congregación en el barrio
        $partial = Congregations::pivot('neighborhood')->where('congregation_id', $congregation->id)->pluck('partial', 'model_id');
        $mine = fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')->where('congregation_id', $congregation->id);
        $neighborhoods = Neighborhood::withoutGlobalScopes()->whereNull('neighborhoods.deleted_at')
            ->whereIn('id', $partial->keys())
            ->with('city:id,name')
            ->withCount(['blocks as total_blocks_count' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at'),
                'blocks' => $mine, 'blocks as free_blocks_count' => fn ($q) => $mine($q)->whereNull('territory_id')])
            ->orderBy('name')->get(['id', 'name', 'city_id', 'color', 'center_lat', 'center_lng', 'notes'])
            ->each(fn ($n) => $n->setAttribute('partial', (bool) $partial[$n->id]));

        $congregation->setRelation('neighborhoods', $neighborhoods);
        $congregation->setRelation('users', $congregation->users()->orderBy('username')->get(['users.id', 'users.person_id', 'users.username', 'users.active'])->makeHidden('pivot'));
        $congregation->setAttribute('territories_count', Territory::withoutGlobalScopes()->whereNull('deleted_at')->where('congregation_id', $congregation->id)->count());
        $congregation->setAttribute('blocks_count', $neighborhoods->sum('blocks_count'));
        $congregation->setAttribute('free_blocks_count', $neighborhoods->sum('free_blocks_count'));

        return $congregation;
    }

    private function syncUsers(Congregation $congregation, array $ids): void
    {
        $congregation->users()->sync(array_values(array_unique(array_map('intval', $ids))));
        Congregations::forget();
    }
}
