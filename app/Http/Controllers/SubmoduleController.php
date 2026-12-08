<?php

namespace App\Http\Controllers;

use App\Http\Requests\Submodule\SubmoduleAllRequest;
use App\Http\Requests\Submodule\SubmoduleDeleteRequest;
use App\Http\Requests\Submodule\SubmoduleFindRequest;
use App\Http\Requests\Submodule\SubmoduleRestoreRequest;
use App\Http\Requests\Submodule\SubmoduleStoreRequest;
use App\Http\Requests\Submodule\SubmoduleUpdateRequest;
use App\Http\Resources\Submodule\SubmoduleCollection;
use App\Http\Resources\Submodule\SubmoduleResource;
use App\Models\Submodule;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

class SubmoduleController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(SubmoduleAllRequest $request)
    {
        try {
            $submodules = Submodule::with(['module:id,name', 'permission:id,name,title'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->filled('module_id'), function ($query) use ($request) {
                    return $query->where('module_id', $request->input('module_id'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $submodules = $submodules->paginate($request->integer('per_page', max($submodules->count(), 1)));

            return $this->successResponse(
                new SubmoduleCollection($submodules),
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

    public function find(SubmoduleFindRequest $request, $id)
    {
        try {
            $submodule = Submodule::with(['module:id,name', 'permission:id,name,title'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new SubmoduleResource($submodule),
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

    public function store(SubmoduleStoreRequest $request)
    {
        try {
            $submodule = new Submodule();
            $submodule->name = $request->input('name');
            $submodule->url = $request->input('url');
            $submodule->icon = $request->input('icon');
            $submodule->sort_order = $request->integer('sort_order', 0);
            $submodule->module_id = $request->input('module_id');
            $submodule->permission_id = $request->input('permission_id');
            $submodule->save();

            return $this->successResponse(
                new SubmoduleResource($submodule->load(['module:id,name', 'permission:id,name,title'])),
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

    public function update(SubmoduleUpdateRequest $request, $id)
    {
        try {
            $submodule = Submodule::findOrFail($id);
            $submodule->name = $request->input('name');
            $submodule->url = $request->input('url');
            $submodule->icon = $request->input('icon');
            $submodule->sort_order = $request->integer('sort_order', 0);
            $submodule->module_id = $request->input('module_id');
            $submodule->permission_id = $request->input('permission_id');
            $submodule->save();

            return $this->successResponse(
                new SubmoduleResource($submodule->load(['module:id,name', 'permission:id,name,title'])),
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

    public function delete(SubmoduleDeleteRequest $request, $id)
    {
        try {
            $submodule = Submodule::findOrFail($id);
            $submodule->delete();

            return $this->successResponse(
                new SubmoduleResource($submodule->load(['module:id,name', 'permission:id,name,title'])),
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

    public function restore(SubmoduleRestoreRequest $request, $id)
    {
        try {
            $submodule = Submodule::withTrashed()->findOrFail($id);
            $submodule->restore();

            return $this->successResponse(
                new SubmoduleResource($submodule->load(['module:id,name', 'permission:id,name,title'])),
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
