<?php

namespace App\Http\Controllers;

use App\Http\Requests\Permission\PermissionAllRequest;
use App\Http\Requests\Permission\PermissionFindRequest;
use App\Http\Requests\Permission\PermissionStoreRequest;
use App\Http\Requests\Permission\PermissionUpdateRequest;
use App\Http\Resources\Permission\PermissionCollection;
use App\Http\Resources\Permission\PermissionResource;
use App\Models\Permission;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

class PermissionController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(PermissionAllRequest $request)
    {
        try {
            $permissions = Permission::when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $permissions = $permissions->paginate($request->integer('per_page', max($permissions->count(), 1)));

            return $this->successResponse(
                new PermissionCollection($permissions),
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

    public function find(PermissionFindRequest $request, $id)
    {
        try {
            $permission = Permission::findOrFail($id);

            return $this->successResponse(
                new PermissionResource($permission),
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

    public function store(PermissionStoreRequest $request)
    {
        try {
            $permission = new Permission();
            $permission->name = $request->input('name');
            $permission->title = $request->input('title');
            $permission->description = $request->input('description');
            $permission->save();

            return $this->successResponse(
                new PermissionResource($permission),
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

    public function update(PermissionUpdateRequest $request, $id)
    {
        try {
            $permission = Permission::findOrFail($id);
            $permission->name = $request->input('name');
            $permission->title = $request->input('title');
            $permission->description = $request->input('description');
            $permission->save();

            return $this->successResponse(
                new PermissionResource($permission),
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
