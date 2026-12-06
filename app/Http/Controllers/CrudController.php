<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Base de los CRUD con las mismas rutas y respuestas que kanri-backend:
 * all (búsqueda, orden, paginación, inactivos) · find · store · update · delete (desactiva) · restore.
 * Cada recurso declara su modelo, relaciones, columnas de búsqueda y reglas; los permisos se validan en la ruta.
 */
abstract class CrudController extends Controller
{
    use ApiResponser;

    /** @var class-string<Model> */
    protected string $model;
    protected array $with = [];
    protected array $search = [];
    protected array $sortable = ['id', 'created_at', 'updated_at'];
    protected array $filters = []; // parámetros de la URL que filtran por columna: ['territory_id']

    /** FormRequest de cada acción (['store' => StoreXRequest::class, 'update' => UpdateXRequest::class]); si no hay, se usa rules(). */
    protected array $requests = [];

    protected function rules(?Model $model): array
    {
        return [];
    }

    protected function labels(): array
    {
        return [];
    }

    protected function query(Request $request): Builder
    {
        return $this->model::with($this->with);
    }

    /** Qué se devuelve por cada fila (permite agregar campos calculados). */
    protected function present(Model $model): mixed
    {
        return $model;
    }

    protected function presentMany($rows)
    {
        return $rows->map(fn ($m) => $this->present($m))->values();
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
    }

    protected function validated(Request $request, ?Model $model): array
    {
        if ($class = $this->requests[$model ? 'update' : 'store'] ?? null) {
            return app($class)->validated(); // el FormRequest se valida al resolverlo (422 con {message, errors})
        }

        return $request->validate($this->rules($model), [], $this->labels());
    }

    protected function guard(Model $model, Request $request): void
    {
    }

    public function all(Request $request)
    {
        try {
            $request->validate([
                'per_page' => ['nullable', 'integer', 'min:1', 'max:10000'],
                'search' => ['nullable', 'string'],
                'column' => ['nullable', 'string'],
                'dir' => ['nullable', 'in:asc,desc'],
            ]);

            $query = $this->query($request);

            foreach ($this->filters as $filter) {
                $query->when($request->filled($filter), fn ($q) => $q->where($filter, $request->input($filter)));
            }
            $query->when($request->filled('search') && $this->search, function ($q) use ($request) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($request->input('search'))).'%';
                $q->where(function ($sq) use ($like) {
                    foreach ($this->search as $col) {
                        str_contains($col, '.')
                            ? $sq->orWhereHas(explode('.', $col)[0], fn ($r) => $r->where(explode('.', $col)[1], 'LIKE', $like))
                            : $sq->orWhere($col, 'LIKE', $like);
                    }
                });
            });
            $query->when($request->boolean('with_trashed') && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($this->model)), fn ($q) => $q->withTrashed());

            $column = in_array($request->input('column'), $this->sortable, true) ? $request->input('column') : $this->sortable[1] ?? 'id';
            $query->orderBy($column, $request->input('dir', $request->filled('column') ? 'asc' : 'desc'));

            $page = $query->paginate($request->integer('per_page', 100));

            return $this->successResponse(
                ['data' => $this->presentMany(collect($page->items()))] + $this->paginated($page, fn ($m) => $m),
            );
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function find(Request $request, $id)
    {
        try {
            $query = $this->query($request);
            if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($this->model))) {
                $query->withTrashed();
            }

            return $this->successResponse($this->present($query->findOrFail($id)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function store(Request $request)
    {
        try {
            $data = $this->prepare($this->validated($request, null), null, $request);
            $model = DB::transaction(function () use ($data, $request) {
                $model = new $this->model;
                $model->fill(collect($data)->only($model->getFillable())->all())->save();
                $this->saved($model, $data, $request);

                return $model;
            });

            return $this->successResponse($this->present($model->fresh($this->with)), 'Operación completada con éxito.', 201);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $model = $this->query($request)->findOrFail($id);
            $this->guard($model, $request);
            $data = $this->prepare($this->validated($request, $model), $model, $request);
            DB::transaction(function () use ($model, $data, $request) {
                $model->fill(collect($data)->only($model->getFillable())->all())->save();
                $this->saved($model, $data, $request);
            });

            return $this->successResponse($this->present($model->fresh($this->with)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function delete(Request $request, $id)
    {
        try {
            $model = $this->query($request)->findOrFail($id);
            $this->guard($model, $request);
            $model->delete();

            return $this->successResponse($this->present($model));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function restore(Request $request, $id)
    {
        try {
            $model = $this->query($request)->withTrashed()->findOrFail($id);
            $model->restore();

            return $this->successResponse($this->present($model->fresh($this->with)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
