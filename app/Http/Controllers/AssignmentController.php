<?php

namespace App\Http\Controllers;

use App\Http\Requests\Assignment\AssignmentAllRequest;
use App\Http\Requests\Assignment\AssignmentDeleteRequest;
use App\Http\Requests\Assignment\AssignmentFindRequest;
use App\Http\Requests\Assignment\AssignmentRestoreRequest;
use App\Http\Requests\Assignment\AssignmentStoreRequest;
use App\Http\Requests\Assignment\AssignmentUpdateRequest;
use App\Http\Resources\Assignment\AssignmentCollection;
use App\Http\Resources\Assignment\AssignmentResource;
use App\Models\Catalogs\Assignment;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Catálogo «asignación» (tabla subitems): all, find, store, update, delete, restore. Respuestas en AssignmentResource / AssignmentCollection. */
class AssignmentController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(AssignmentAllRequest $request)
    {
        try {
            $assignments = Assignment::with(['ranks:id,name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $assignments = $assignments->paginate($request->integer('per_page', max($assignments->count(), 1)));

            return $this->successResponse(
                new AssignmentCollection($assignments),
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

    public function find(AssignmentFindRequest $request, $id)
    {
        try {
            $assignment = Assignment::withTrashed()->with(['ranks:id,name'])->findOrFail($id);

            return $this->successResponse(
                new AssignmentResource($assignment),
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

    public function store(AssignmentStoreRequest $request)
    {
        try {
            $assignment = DB::transaction(function () use ($request) {
                $assignment = new Assignment();
                $assignment->name = $request->input('name');
                $assignment->description = $request->input('description');
                $assignment->save();
                $assignment->ranks()->sync($request->input('related_ids', []));

                return $assignment;
            });
            $assignment->load('ranks:id,name');

            return $this->successResponse(
                new AssignmentResource($assignment),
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

    public function update(AssignmentUpdateRequest $request, $id)
    {
        try {
            $assignment = DB::transaction(function () use ($request, $id) {
                $assignment = Assignment::findOrFail($id);
                $assignment->name = $request->input('name');
                $assignment->description = $request->input('description');
                $assignment->save();
                if ($request->has('related_ids')) {
                    $assignment->ranks()->sync($request->input('related_ids', []));
                }

                return $assignment;
            });
            $assignment->load('ranks:id,name');

            return $this->successResponse(
                new AssignmentResource($assignment),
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

    public function delete(AssignmentDeleteRequest $request, $id)
    {
        try {
            $assignment = Assignment::with(['ranks:id,name'])->findOrFail($id);
            $assignment->delete();

            return $this->successResponse(
                new AssignmentResource($assignment),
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

    public function restore(AssignmentRestoreRequest $request, $id)
    {
        try {
            $assignment = Assignment::withTrashed()->with(['ranks:id,name'])->findOrFail($id);
            $assignment->restore();

            return $this->successResponse(
                new AssignmentResource($assignment),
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
