<?php

namespace App\Http\Controllers;

use App\Http\Requests\Department\DepartmentAllRequest;
use App\Http\Requests\Department\DepartmentDeleteRequest;
use App\Http\Requests\Department\DepartmentFindRequest;
use App\Http\Requests\Department\DepartmentRestoreRequest;
use App\Http\Requests\Department\DepartmentStoreRequest;
use App\Http\Requests\Department\DepartmentUpdateRequest;
use App\Http\Resources\Location\DepartmentCollection;
use App\Http\Resources\Location\DepartmentResource;
use App\Models\Department;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Departamentos de un país (filtro country_id). Cada departamento abre sus ciudades. */
class DepartmentController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(DepartmentAllRequest $request)
    {
        try {
            $departments = Department::with('country:id,name,iso2')->withCount('cities')
                ->when($request->filled('country_id'), fn ($query) => $query->where('country_id', $request->input('country_id')))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $departments = $departments->paginate($request->integer('per_page', max($departments->count(), 1)));

            return $this->successResponse(
                new DepartmentCollection($departments),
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

    public function find(DepartmentFindRequest $request, $id)
    {
        try {
            $department = Department::with('country:id,name,iso2')->withCount('cities')->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new DepartmentResource($department),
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

    public function store(DepartmentStoreRequest $request)
    {
        try {
            $department = new Department();
            $department->country_id = $request->input('country_id');
            $department->name = trim($request->input('name'));

            $department->save();

            $department->load('country:id,name,iso2')->loadCount('cities');

            return $this->successResponse(
                new DepartmentResource($department),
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

    public function update(DepartmentUpdateRequest $request, $id)
    {
        try {
            $department = Department::findOrFail($id);
            $department->country_id = $request->input('country_id');
            $department->name = trim($request->input('name'));

            $department->save();

            $department->load('country:id,name,iso2')->loadCount('cities');

            return $this->successResponse(
                new DepartmentResource($department),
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

    public function delete(DepartmentDeleteRequest $request, $id)
    {
        try {
            $department = Department::findOrFail($id);
            $department->delete();

            $department->load('country:id,name,iso2')->loadCount('cities');

            return $this->successResponse(
                new DepartmentResource($department),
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

    public function restore(DepartmentRestoreRequest $request, $id)
    {
        try {
            $department = Department::withTrashed()->findOrFail($id);
            $department->restore();

            $department->load('country:id,name,iso2')->loadCount('cities');

            return $this->successResponse(
                new DepartmentResource($department),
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
