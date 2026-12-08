<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonType\PersonTypeAllRequest;
use App\Http\Requests\PersonType\PersonTypeDeleteRequest;
use App\Http\Requests\PersonType\PersonTypeFindRequest;
use App\Http\Requests\PersonType\PersonTypeRestoreRequest;
use App\Http\Requests\PersonType\PersonTypeStoreRequest;
use App\Http\Requests\PersonType\PersonTypeUpdateRequest;
use App\Http\Resources\PersonType\PersonTypeCollection;
use App\Http\Resources\PersonType\PersonTypeResource;
use App\Models\Catalogs\PersonType;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Catálogo «tipo de persona» (tabla subitems): all, find, store, update, delete, restore. Respuestas en PersonTypeResource / PersonTypeCollection. */
class PersonTypeController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(PersonTypeAllRequest $request)
    {
        try {
            $person_types = PersonType::with(['documentTypes:id,name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $person_types = $person_types->paginate($request->integer('per_page', max($person_types->count(), 1)));

            return $this->successResponse(
                new PersonTypeCollection($person_types),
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

    public function find(PersonTypeFindRequest $request, $id)
    {
        try {
            $person_type = PersonType::withTrashed()->with(['documentTypes:id,name'])->findOrFail($id);

            return $this->successResponse(
                new PersonTypeResource($person_type),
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

    public function store(PersonTypeStoreRequest $request)
    {
        try {
            $person_type = DB::transaction(function () use ($request) {
                $person_type = new PersonType();
                $person_type->name = $request->input('name');
                $person_type->description = $request->input('description');
                $person_type->save();
                $person_type->documentTypes()->sync($request->input('related_ids', []));

                return $person_type;
            });
            $person_type->load('documentTypes:id,name');

            return $this->successResponse(
                new PersonTypeResource($person_type),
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

    public function update(PersonTypeUpdateRequest $request, $id)
    {
        try {
            $person_type = DB::transaction(function () use ($request, $id) {
                $person_type = PersonType::findOrFail($id);
                $person_type->name = $request->input('name');
                $person_type->description = $request->input('description');
                $person_type->save();
                if ($request->has('related_ids')) {
                    $person_type->documentTypes()->sync($request->input('related_ids', []));
                }

                return $person_type;
            });
            $person_type->load('documentTypes:id,name');

            return $this->successResponse(
                new PersonTypeResource($person_type),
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

    public function delete(PersonTypeDeleteRequest $request, $id)
    {
        try {
            $person_type = PersonType::with(['documentTypes:id,name'])->findOrFail($id);
            $person_type->delete();

            return $this->successResponse(
                new PersonTypeResource($person_type),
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

    public function restore(PersonTypeRestoreRequest $request, $id)
    {
        try {
            $person_type = PersonType::withTrashed()->with(['documentTypes:id,name'])->findOrFail($id);
            $person_type->restore();

            return $this->successResponse(
                new PersonTypeResource($person_type),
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
