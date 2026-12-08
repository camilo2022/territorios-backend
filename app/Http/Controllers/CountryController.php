<?php

namespace App\Http\Controllers;

use App\Http\Requests\Country\CountryAllRequest;
use App\Http\Requests\Country\CountryDeleteRequest;
use App\Http\Requests\Country\CountryFindRequest;
use App\Http\Requests\Country\CountryRestoreRequest;
use App\Http\Requests\Country\CountryStoreRequest;
use App\Http\Requests\Country\CountryUpdateRequest;
use App\Http\Resources\Location\CountryCollection;
use App\Http\Resources\Location\CountryResource;
use App\Models\Country;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Países (catálogo de kanri). Cada país abre sus departamentos. */
class CountryController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(CountryAllRequest $request)
    {
        try {
            $countries = Country::withCount('departments')
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $countries = $countries->paginate($request->integer('per_page', max($countries->count(), 1)));

            return $this->successResponse(
                new CountryCollection($countries),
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

    public function find(CountryFindRequest $request, $id)
    {
        try {
            $country = Country::withCount('departments')->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new CountryResource($country),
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

    public function store(CountryStoreRequest $request)
    {
        try {
            $country = new Country();
            $country->name = trim($request->input('name'));
            $country->iso2 = $request->filled('iso2') ? strtoupper($request->input('iso2')) : null;

            $country->save();

            $country->loadCount('departments');

            return $this->successResponse(
                new CountryResource($country),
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

    public function update(CountryUpdateRequest $request, $id)
    {
        try {
            $country = Country::findOrFail($id);
            $country->name = trim($request->input('name'));
            $country->iso2 = $request->filled('iso2') ? strtoupper($request->input('iso2')) : null;

            $country->save();

            $country->loadCount('departments');

            return $this->successResponse(
                new CountryResource($country),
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

    public function delete(CountryDeleteRequest $request, $id)
    {
        try {
            $country = Country::findOrFail($id);
            $country->delete();

            $country->loadCount('departments');

            return $this->successResponse(
                new CountryResource($country),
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

    public function restore(CountryRestoreRequest $request, $id)
    {
        try {
            $country = Country::withTrashed()->findOrFail($id);
            $country->restore();

            $country->loadCount('departments');

            return $this->successResponse(
                new CountryResource($country),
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
