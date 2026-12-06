<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

/** Catálogo País → Departamento → Ciudad para ubicar congregaciones y territorios (y centrar el mapa al buscar una ciudad). */
class GeoController extends Controller
{
    use ApiResponser;

    public function countries()
    {
        return $this->successResponse(Country::orderBy('name')->get());
    }

    public function departments(Request $request)
    {
        return $this->successResponse(
            Department::with('country:id,name')->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->input('country_id')))
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))->orderBy('name')->limit(300)->get()
        );
    }

    public function cities(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string'], 'department_id' => ['nullable', 'integer']]);

        return $this->successResponse(
            City::with('department.country')
                ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->input('department_id')))
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
                ->orderBy('name')->limit(50)->get()
        );
    }
}
