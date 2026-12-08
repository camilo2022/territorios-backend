<?php

namespace App\Http\Controllers;

use App\Http\Requests\Kinship\KinshipAllRequest;
use App\Http\Requests\Kinship\KinshipDeleteRequest;
use App\Http\Requests\Kinship\KinshipFindRequest;
use App\Http\Requests\Kinship\KinshipRestoreRequest;
use App\Http\Requests\Kinship\KinshipStoreRequest;
use App\Http\Requests\Kinship\KinshipUpdateRequest;
use App\Http\Resources\Kinship\KinshipCollection;
use App\Http\Resources\Kinship\KinshipResource;
use App\Models\Catalogs\Kinship;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Catálogo «parentesco» (tabla subitems): all, find, store, update, delete, restore. Respuestas en KinshipResource / KinshipCollection. */
class KinshipController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(KinshipAllRequest $request)
    {
        try {
            $kinships = Kinship::query()->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $kinships = $kinships->paginate($request->integer('per_page', max($kinships->count(), 1)));

            return $this->successResponse(
                new KinshipCollection($kinships),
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

    public function find(KinshipFindRequest $request, $id)
    {
        try {
            $kinship = Kinship::withTrashed()->findOrFail($id);

            return $this->successResponse(
                new KinshipResource($kinship),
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

    public function store(KinshipStoreRequest $request)
    {
        try {
            $kinship = new Kinship();
            $kinship->name = $request->input('name');
            $kinship->description = $request->input('description');
            $kinship->save();

            return $this->successResponse(
                new KinshipResource($kinship),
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

    public function update(KinshipUpdateRequest $request, $id)
    {
        try {
            $kinship = Kinship::findOrFail($id);
            $kinship->name = $request->input('name');
            $kinship->description = $request->input('description');
            $kinship->save();

            return $this->successResponse(
                new KinshipResource($kinship),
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

    public function delete(KinshipDeleteRequest $request, $id)
    {
        try {
            $kinship = Kinship::findOrFail($id);
            $kinship->delete();

            return $this->successResponse(
                new KinshipResource($kinship),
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

    public function restore(KinshipRestoreRequest $request, $id)
    {
        try {
            $kinship = Kinship::withTrashed()->findOrFail($id);
            $kinship->restore();

            return $this->successResponse(
                new KinshipResource($kinship),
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
