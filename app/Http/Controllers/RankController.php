<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rank\RankAllRequest;
use App\Http\Requests\Rank\RankDeleteRequest;
use App\Http\Requests\Rank\RankFindRequest;
use App\Http\Requests\Rank\RankRestoreRequest;
use App\Http\Requests\Rank\RankStoreRequest;
use App\Http\Requests\Rank\RankUpdateRequest;
use App\Http\Resources\Rank\RankCollection;
use App\Http\Resources\Rank\RankResource;
use App\Models\Catalogs\Rank;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Catálogo «rango» (tabla subitems): all, find, store, update, delete, restore. Respuestas en RankResource / RankCollection. */
class RankController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(RankAllRequest $request)
    {
        try {
            $ranks = Rank::with(['assignments:id,name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $ranks = $ranks->paginate($request->integer('per_page', max($ranks->count(), 1)));

            return $this->successResponse(
                new RankCollection($ranks),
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

    public function find(RankFindRequest $request, $id)
    {
        try {
            $rank = Rank::withTrashed()->with(['assignments:id,name'])->findOrFail($id);

            return $this->successResponse(
                new RankResource($rank),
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

    public function store(RankStoreRequest $request)
    {
        try {
            $rank = DB::transaction(function () use ($request) {
                $rank = new Rank();
                $rank->name = $request->input('name');
                $rank->description = $request->input('description');
                $rank->save();
                $rank->assignments()->sync($request->input('related_ids', []));

                return $rank;
            });
            $rank->load('assignments:id,name');

            return $this->successResponse(
                new RankResource($rank),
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

    public function update(RankUpdateRequest $request, $id)
    {
        try {
            $rank = DB::transaction(function () use ($request, $id) {
                $rank = Rank::findOrFail($id);
                $rank->name = $request->input('name');
                $rank->description = $request->input('description');
                $rank->save();
                if ($request->has('related_ids')) {
                    $rank->assignments()->sync($request->input('related_ids', []));
                }

                return $rank;
            });
            $rank->load('assignments:id,name');

            return $this->successResponse(
                new RankResource($rank),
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

    public function delete(RankDeleteRequest $request, $id)
    {
        try {
            $rank = Rank::with(['assignments:id,name'])->findOrFail($id);
            $rank->delete();

            return $this->successResponse(
                new RankResource($rank),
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

    public function restore(RankRestoreRequest $request, $id)
    {
        try {
            $rank = Rank::withTrashed()->with(['assignments:id,name'])->findOrFail($id);
            $rank->restore();

            return $this->successResponse(
                new RankResource($rank),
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
