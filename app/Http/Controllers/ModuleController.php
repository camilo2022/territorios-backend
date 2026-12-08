<?php

namespace App\Http\Controllers;

use App\Http\Requests\Module\ModuleAllRequest;
use App\Http\Requests\Module\ModuleDeleteRequest;
use App\Http\Requests\Module\ModuleFindRequest;
use App\Http\Requests\Module\ModuleRestoreRequest;
use App\Http\Requests\Module\ModuleStoreRequest;
use App\Http\Requests\Module\ModuleUpdateRequest;
use App\Http\Resources\Module\ModuleCollection;
use App\Http\Resources\Module\ModuleResource;
use App\Models\Module;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

class ModuleController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(ModuleAllRequest $request)
    {
        try {
            $modules = Module::with(['submodules.permission:id,name,title'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $modules = $modules->paginate($request->integer('per_page', max($modules->count(), 1)));

            return $this->successResponse(
                new ModuleCollection($modules),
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

    public function find(ModuleFindRequest $request, $id)
    {
        try {
            $module = Module::with(['submodules.permission:id,name,title'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new ModuleResource($module),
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

    public function store(ModuleStoreRequest $request)
    {
        try {
            $module = new Module();
            $module->name = $request->input('name');
            $module->icon = $request->input('icon');
            $module->sort_order = $request->integer('sort_order', 0);
            $module->save();

            return $this->successResponse(
                new ModuleResource($module->load(['submodules.permission:id,name,title'])),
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

    public function update(ModuleUpdateRequest $request, $id)
    {
        try {
            $module = Module::findOrFail($id);
            $module->name = $request->input('name');
            $module->icon = $request->input('icon');
            $module->sort_order = $request->integer('sort_order', 0);
            $module->save();

            return $this->successResponse(
                new ModuleResource($module->load(['submodules.permission:id,name,title'])),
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

    public function delete(ModuleDeleteRequest $request, $id)
    {
        try {
            $module = Module::findOrFail($id);
            $module->delete();

            return $this->successResponse(
                new ModuleResource($module->load(['submodules.permission:id,name,title'])),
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

    public function restore(ModuleRestoreRequest $request, $id)
    {
        try {
            $module = Module::withTrashed()->findOrFail($id);
            $module->restore();

            return $this->successResponse(
                new ModuleResource($module->load(['submodules.permission:id,name,title'])),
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
