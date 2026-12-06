<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use App\Support\Congregations;

class UserController extends CrudController
{
    protected string $model = User::class;
    protected array $with = ['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name'];
    protected array $search = ['name', 'username', 'email', 'phone'];
    protected array $requests = ['store' => StoreUserRequest::class, 'update' => UpdateUserRequest::class];
    protected array $sortable = ['id', 'name', 'username', 'created_at'];

    /** Quien pertenece a congregaciones solo ve y administra a la gente de ellas (filtro opcional congregation_id). */
    protected function query(Request $request): Builder
    {
        $ids = Congregations::ids();

        return parent::query($request)
            ->when($ids, fn ($q) => $q->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids)))
            ->when($request->filled('congregation_id'), fn ($q) => $q->whereHas('congregations', fn ($c) => $c->where('congregations.id', $request->integer('congregation_id'))));
    }



    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        // Un usuario de congregación solo asocia gente a sus propias congregaciones (lo valida Scope::exists);
        // al editar, conserva las congregaciones del usuario que él no administra
        if ($model && array_key_exists('congregation_ids', $data) && ($mine = Congregations::ids())) {
            $others = $model->congregations()->pluck('congregations.id')->diff($mine)->all();
            $data['congregation_ids'] = array_values(array_unique([...$data['congregation_ids'], ...$others]));
        }
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if (array_key_exists('congregation_ids', $data)) {
            $model->congregations()->sync($data['congregation_ids'] ?? []);
            Congregations::forget($model);
        }
        if (array_key_exists('role_ids', $data)) {
            $model->syncRoles(Role::whereIn('id', $data['role_ids'] ?? [])->where('guard_name', 'api')->get());
        }
        if (array_key_exists('permission_ids', $data)) {
            $model->syncPermissions(\App\Models\Permission::whereIn('id', $data['permission_ids'] ?? [])->get());
        }
        // Cambiar la contraseña o desactivar cierra las sesiones abiertas
        if (isset($data['password']) || ($data['active'] ?? true) === false) {
            $model->tokens()->delete();
        }
    }

    public function delete(Request $request, $id)
    {
        try {
            $user = $this->query($request)->findOrFail($id);
            if ($user->id === $request->user()->id) {
                throw new \DomainException('No puedes desactivar tu propio usuario.');
            }
            $user->tokens()->delete();
            $user->delete();

            return $this->successResponse($user);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Lista corta (id, nombre) para escoger capitán o auxiliar sin necesitar permisos de seguridad. */
    public function options(Request $request)
    {
        $users = $this->query($request)->where('active', true)
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
            ->orderBy('name')->get(['id', 'name', 'username']);

        return $this->successResponse($users);
    }
}
