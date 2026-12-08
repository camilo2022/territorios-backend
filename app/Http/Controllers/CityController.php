<?php

namespace App\Http\Controllers;

use App\Http\Requests\City\CityAllRequest;
use App\Http\Requests\City\CityDeleteRequest;
use App\Http\Requests\City\CityFindRequest;
use App\Http\Requests\City\CityRestoreRequest;
use App\Http\Requests\City\CityStoreRequest;
use App\Http\Requests\City\CityUpdateRequest;
use App\Http\Resources\Location\CityCollection;
use App\Http\Resources\Location\CityResource;
use App\Models\City;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Ciudades de un departamento (filtro department_id). Cada ciudad abre sus barrios. */
class CityController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(CityAllRequest $request)
    {
        try {
            $cities = City::with(['department:id,name,country_id', 'department.country:id,name'])->withCount('neighborhoods')
                ->when($request->filled('department_id'), fn ($query) => $query->where('department_id', $request->input('department_id')))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $cities = $cities->paginate($request->integer('per_page', max($cities->count(), 1)));

            return $this->successResponse(
                new CityCollection($cities),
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

    public function find(CityFindRequest $request, $id)
    {
        try {
            $city = City::with(['department:id,name,country_id', 'department.country:id,name'])->withCount('neighborhoods')->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new CityResource($city),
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

    public function store(CityStoreRequest $request)
    {
        try {
            $city = new City();
            $city->department_id = $request->input('department_id');
            $city->name = trim($request->input('name'));
            $city->latitude = $request->input('latitude');
            $city->longitude = $request->input('longitude');

            $city->save();

            $city->load(['department:id,name,country_id', 'department.country:id,name'])->loadCount('neighborhoods');

            return $this->successResponse(
                new CityResource($city),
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

    public function update(CityUpdateRequest $request, $id)
    {
        try {
            $city = City::findOrFail($id);
            $city->department_id = $request->input('department_id');
            $city->name = trim($request->input('name'));
            $city->latitude = $request->input('latitude');
            $city->longitude = $request->input('longitude');

            $city->save();

            $city->load(['department:id,name,country_id', 'department.country:id,name'])->loadCount('neighborhoods');

            return $this->successResponse(
                new CityResource($city),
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

    public function delete(CityDeleteRequest $request, $id)
    {
        try {
            $city = City::findOrFail($id);
            $city->delete();

            $city->load(['department:id,name,country_id', 'department.country:id,name'])->loadCount('neighborhoods');

            return $this->successResponse(
                new CityResource($city),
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

    public function restore(CityRestoreRequest $request, $id)
    {
        try {
            $city = City::withTrashed()->findOrFail($id);
            $city->restore();

            $city->load(['department:id,name,country_id', 'department.country:id,name'])->loadCount('neighborhoods');

            return $this->successResponse(
                new CityResource($city),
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
