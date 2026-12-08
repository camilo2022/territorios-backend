<?php

namespace App\Http\Controllers;

use App\Http\Requests\Geo\GeoCitiesRequest;
use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

/** Catálogo País → Departamento → Ciudad para ubicar congregaciones y territorios (y centrar el mapa al buscar una ciudad). */
class GeoController extends Controller
{
    use ApiMessage, ApiResponser;

    public function countries()
    {
        try {
            return $this->successResponse(Country::orderBy('name')->get(), $this->getMessage('Success'), 200);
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

    public function departments(Request $request)
    {
        try {
            return $this->successResponse(
                Department::with('country:id,name')->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->input('country_id')))
                    ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))->orderBy('name')->limit(300)->get(),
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

    public function cities(GeoCitiesRequest $request)
    {
        try {
            return $this->successResponse(
                City::with('department.country')
                    ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->input('department_id')))
                    ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
                    ->orderBy('name')->limit(50)->get(),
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
