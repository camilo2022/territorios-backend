<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UserAllRequest;
use App\Http\Requests\User\UserDeleteRequest;
use App\Http\Requests\User\UserFindRequest;
use App\Http\Requests\User\UserOptionsRequest;
use App\Http\Requests\User\UserRestoreRequest;
use App\Http\Requests\User\UserStoreRequest;
use App\Http\Requests\User\UserUpdateRequest;
use App\Http\Resources\User\UserCollection;
use App\Http\Resources\User\UserResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Congregations;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Quien pertenece a congregaciones solo ve y administra a la gente de ellas (filtro opcional congregation_id). */
class UserController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(UserAllRequest $request)
    {
        try {
            $ids = Congregations::ids();

            $users = User::with(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name', 'person'])
                ->when($ids, function ($query) use ($ids) {
                    return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids));
                })
                ->when($request->filled('congregation_id'), function ($query) use ($request) {
                    return $query->whereHas('congregations', fn ($c) => $c->where('congregations.id', $request->integer('congregation_id')));
                })
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $users = $users->paginate($request->integer('per_page', max($users->count(), 1)));

            return $this->successResponse(
                new UserCollection($users),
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

    public function find(UserFindRequest $request, $id)
    {
        try {
            $ids = Congregations::ids();

            $user = User::with(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name', 'person'])
                ->withTrashed()
                ->when($ids, function ($query) use ($ids) {
                    return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids));
                })
                ->findOrFail($id);

            return $this->successResponse(
                new UserResource($user),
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

    public function store(UserStoreRequest $request)
    {
        try {
            $user = DB::transaction(function () use ($request) {
                $user = new User();
                $user->person_id = $request->input('person_id');
                $user->username = $request->input('username');
                $user->password = $request->input('password');
                $user->active = $request->boolean('active', true);
                $user->save();

                if ($request->has('congregation_ids')) {
                    $user->congregations()->sync($request->input('congregation_ids') ?? []);
                    Congregations::forget($user);
                }
                if ($request->has('role_ids')) {
                    $user->syncRoles(Role::whereIn('id', $request->input('role_ids') ?? [])->where('guard_name', 'api')->get());
                }
                if ($request->has('permission_ids')) {
                    $user->syncPermissions(Permission::whereIn('id', $request->input('permission_ids') ?? [])->get());
                }

                return $user;
            });

            return $this->successResponse(
                new UserResource($user->fresh(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name', 'person'])),
                $this->getMessage('Success'),
                201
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

    public function update(UserUpdateRequest $request, $id)
    {
        try {
            $mine = Congregations::ids();

            $user = User::when($mine, function ($query) use ($mine) {
                return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $mine));
            })->findOrFail($id);

            DB::transaction(function () use ($request, $user, $mine) {
                $user->person_id = $request->input('person_id');
                $user->username = $request->input('username');
                if ($request->filled('password')) {
                    $user->password = $request->input('password');
                }
                if ($request->has('active')) {
                    $user->active = $request->boolean('active');
                }
                $user->save();

                if ($request->has('congregation_ids')) {
                    $congregation_ids = $request->input('congregation_ids') ?? [];
                    // Un usuario de congregación conserva las congregaciones del usuario que él no administra
                    if ($mine) {
                        $others = $user->congregations()->pluck('congregations.id')->diff($mine)->all();
                        $congregation_ids = array_values(array_unique([...$congregation_ids, ...$others]));
                    }
                    $user->congregations()->sync($congregation_ids);
                    Congregations::forget($user);
                }
                if ($request->has('role_ids')) {
                    $user->syncRoles(Role::whereIn('id', $request->input('role_ids') ?? [])->where('guard_name', 'api')->get());
                }
                if ($request->has('permission_ids')) {
                    $user->syncPermissions(Permission::whereIn('id', $request->input('permission_ids') ?? [])->get());
                }
                // Cambiar la contraseña o desactivar cierra las sesiones abiertas
                if ($request->filled('password') || ($request->has('active') && ! $request->boolean('active'))) {
                    $user->tokens()->delete();
                }
            });

            return $this->successResponse(
                new UserResource($user->fresh(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name', 'person'])),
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

    public function delete(UserDeleteRequest $request, $id)
    {
        try {
            $ids = Congregations::ids();

            $user = User::when($ids, function ($query) use ($ids) {
                return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids));
            })->findOrFail($id);

            DB::transaction(function () use ($user) {
                $user->tokens()->delete();
                $user->delete();
            });

            return $this->successResponse(
                new UserResource($user->load(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name'])),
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

    public function restore(UserRestoreRequest $request, $id)
    {
        try {
            $ids = Congregations::ids();

            $user = User::withTrashed()
                ->when($ids, function ($query) use ($ids) {
                    return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids));
                })
                ->findOrFail($id);
            $user->restore();

            return $this->successResponse(
                new UserResource($user->fresh(['roles:id,name,title', 'permissions:id,name,title', 'congregations:id,name', 'person'])),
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

    /** Lista corta (id, nombre) para escoger capitán o auxiliar sin necesitar permisos de seguridad. */
    public function options(UserOptionsRequest $request)
    {
        try {
            $ids = Congregations::ids();

            $users = User::where('active', true)
                ->when($ids, function ($query) use ($ids) {
                    return $query->whereHas('congregations', fn ($c) => $c->whereIn('congregations.id', $ids));
                })
                ->when($request->filled('congregation_id'), function ($query) use ($request) {
                    return $query->whereHas('congregations', fn ($c) => $c->where('congregations.id', $request->integer('congregation_id')));
                })
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->orderBy('username')->get(['id', 'person_id', 'username']);

            return $this->successResponse(
                $users,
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
}
