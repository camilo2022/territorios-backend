<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaritalStatus\MaritalStatusAllRequest;
use App\Http\Requests\MaritalStatus\MaritalStatusDeleteRequest;
use App\Http\Requests\MaritalStatus\MaritalStatusFindRequest;
use App\Http\Requests\MaritalStatus\MaritalStatusRestoreRequest;
use App\Http\Requests\MaritalStatus\MaritalStatusStoreRequest;
use App\Http\Requests\MaritalStatus\MaritalStatusUpdateRequest;
use App\Http\Resources\MaritalStatus\MaritalStatusCollection;
use App\Http\Resources\MaritalStatus\MaritalStatusResource;
use App\Models\Catalogs\MaritalStatus;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Catálogo «estado civil» (tabla subitems): all, find, store, update, delete, restore. Respuestas en MaritalStatusResource / MaritalStatusCollection. */
class MaritalStatusController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(MaritalStatusAllRequest $request)
    {
        try {
            $marital_statuses = MaritalStatus::query()->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $marital_statuses = $marital_statuses->paginate($request->integer('per_page', max($marital_statuses->count(), 1)));

            return $this->successResponse(
                new MaritalStatusCollection($marital_statuses),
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

    public function find(MaritalStatusFindRequest $request, $id)
    {
        try {
            $marital_status = MaritalStatus::withTrashed()->findOrFail($id);

            return $this->successResponse(
                new MaritalStatusResource($marital_status),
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

    public function store(MaritalStatusStoreRequest $request)
    {
        try {
            $marital_status = new MaritalStatus();
            $marital_status->name = $request->input('name');
            $marital_status->description = $request->input('description');
            $marital_status->save();

            return $this->successResponse(
                new MaritalStatusResource($marital_status),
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

    public function update(MaritalStatusUpdateRequest $request, $id)
    {
        try {
            $marital_status = MaritalStatus::findOrFail($id);
            $marital_status->name = $request->input('name');
            $marital_status->description = $request->input('description');
            $marital_status->save();

            return $this->successResponse(
                new MaritalStatusResource($marital_status),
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

    public function delete(MaritalStatusDeleteRequest $request, $id)
    {
        try {
            $marital_status = MaritalStatus::findOrFail($id);
            $marital_status->delete();

            return $this->successResponse(
                new MaritalStatusResource($marital_status),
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

    public function restore(MaritalStatusRestoreRequest $request, $id)
    {
        try {
            $marital_status = MaritalStatus::withTrashed()->findOrFail($id);
            $marital_status->restore();

            return $this->successResponse(
                new MaritalStatusResource($marital_status),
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
