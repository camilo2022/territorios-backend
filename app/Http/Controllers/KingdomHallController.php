<?php

namespace App\Http\Controllers;

use App\Http\Requests\KingdomHall\KingdomHallAllRequest;
use App\Http\Requests\KingdomHall\KingdomHallDeleteRequest;
use App\Http\Requests\KingdomHall\KingdomHallFindRequest;
use App\Http\Requests\KingdomHall\KingdomHallRestoreRequest;
use App\Http\Requests\KingdomHall\KingdomHallStoreRequest;
use App\Http\Requests\KingdomHall\KingdomHallUpdateRequest;
use App\Http\Resources\KingdomHall\KingdomHallCollection;
use App\Http\Resources\KingdomHall\KingdomHallResource;
use App\Models\KingdomHall;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Arr;

/** Salones del reino (los pueden usar varias congregaciones). */
class KingdomHallController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(KingdomHallAllRequest $request)
    {
        try {
            $kingdom_halls = KingdomHall::with(['neighborhood:id,name,city_id', 'neighborhood.city:id,name,department_id', 'neighborhood.city.department:id,name,country_id', 'neighborhood.city.department.country:id,name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                }, fn ($query) => $query->orderBy('name'));

            $kingdom_halls = $kingdom_halls->paginate($request->integer('per_page', max($kingdom_halls->count(), 1)));

            return $this->successResponse(
                new KingdomHallCollection($kingdom_halls),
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

    public function find(KingdomHallFindRequest $request, $id)
    {
        try {
            $kingdom_hall = KingdomHall::with(['neighborhood:id,name,city_id', 'neighborhood.city:id,name,department_id', 'neighborhood.city.department:id,name,country_id', 'neighborhood.city.department.country:id,name'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new KingdomHallResource($kingdom_hall),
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

    public function store(KingdomHallStoreRequest $request)
    {
        try {
            $kingdom_hall = new KingdomHall();
            $kingdom_hall->fill(Arr::only($request->validated(), $kingdom_hall->getFillable()));
            $kingdom_hall->save();

            return $this->successResponse(
                new KingdomHallResource(KingdomHall::with(['neighborhood:id,name,city_id', 'neighborhood.city:id,name,department_id', 'neighborhood.city.department:id,name,country_id', 'neighborhood.city.department.country:id,name'])->findOrFail($kingdom_hall->id)),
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

    public function update(KingdomHallUpdateRequest $request, $id)
    {
        try {
            $kingdom_hall = KingdomHall::findOrFail($id);
            $kingdom_hall->fill(Arr::only($request->validated(), $kingdom_hall->getFillable()));
            $kingdom_hall->save();

            return $this->successResponse(
                new KingdomHallResource(KingdomHall::with(['neighborhood:id,name,city_id', 'neighborhood.city:id,name,department_id', 'neighborhood.city.department:id,name,country_id', 'neighborhood.city.department.country:id,name'])->findOrFail($kingdom_hall->id)),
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

    public function delete(KingdomHallDeleteRequest $request, $id)
    {
        try {
            $kingdom_hall = KingdomHall::findOrFail($id);
            $kingdom_hall->delete();

            return $this->successResponse(
                new KingdomHallResource($kingdom_hall),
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

    public function restore(KingdomHallRestoreRequest $request, $id)
    {
        try {
            $kingdom_hall = KingdomHall::withTrashed()->findOrFail($id);
            $kingdom_hall->restore();

            return $this->successResponse(
                new KingdomHallResource(KingdomHall::with(['neighborhood:id,name,city_id', 'neighborhood.city:id,name,department_id', 'neighborhood.city.department:id,name,country_id', 'neighborhood.city.department.country:id,name'])->findOrFail($kingdom_hall->id)),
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
