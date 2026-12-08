<?php

namespace App\Http\Controllers;

use App\Http\Requests\Role\RoleAllRequest;
use App\Http\Requests\Role\RoleFindRequest;
use App\Http\Requests\Role\RoleStoreRequest;
use App\Http\Requests\Role\RoleUpdateRequest;
use App\Http\Resources\Role\RoleCollection;
use App\Http\Resources\Role\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(RoleAllRequest $request)
    {
        try {
            $roles = Role::with(['permissions:id,name,title'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $roles = $roles->paginate($request->integer('per_page', max($roles->count(), 1)));

            return $this->successResponse(
                new RoleCollection($roles),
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

    public function find(RoleFindRequest $request, $id)
    {
        try {
            $role = Role::with(['permissions:id,name,title'])->findOrFail($id);

            return $this->successResponse(
                new RoleResource($role),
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

    public function store(RoleStoreRequest $request)
    {
        try {
            $role = DB::transaction(function () use ($request) {
                $role = new Role();
                $role->name = $request->input('name');
                $role->title = $request->input('title');
                $role->description = $request->input('description');
                $role->save();

                if ($request->has('permission_ids')) {
                    $role->syncPermissions(Permission::whereIn('id', $request->input('permission_ids') ?? [])->get());
                }

                return $role;
            });

            return $this->successResponse(
                new RoleResource($role->load(['permissions:id,name,title'])),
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

    public function update(RoleUpdateRequest $request, $id)
    {
        try {
            $role = Role::findOrFail($id);

            DB::transaction(function () use ($request, $role) {
                $role->name = $request->input('name');
                $role->title = $request->input('title');
                $role->description = $request->input('description');
                $role->save();

                if ($request->has('permission_ids')) {
                    $role->syncPermissions(Permission::whereIn('id', $request->input('permission_ids') ?? [])->get());
                }
            });

            return $this->successResponse(
                new RoleResource($role->load(['permissions:id,name,title'])),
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
