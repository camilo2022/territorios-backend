<?php

namespace App\Http\Controllers;

use App\Http\Requests\Group\GroupAllRequest;
use App\Http\Requests\Group\GroupDeleteRequest;
use App\Http\Requests\Group\GroupFindRequest;
use App\Http\Requests\Group\GroupRestoreRequest;
use App\Http\Requests\Group\GroupStoreRequest;
use App\Http\Requests\Group\GroupUpdateRequest;
use App\Http\Resources\Group\GroupCollection;
use App\Http\Resources\Group\GroupResource;
use App\Models\Group;
use App\Support\Congregations;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Grupos de una congregación: capitán, subcapitán y miembros (una persona en un solo grupo). */
class GroupController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(GroupAllRequest $request)
    {
        try {
            $groups = Group::with(['congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'assistant:id,first_name,middle_name,last_name,second_last_name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->filled('congregation_id'), fn ($query) => $query->where('congregation_id', $request->input('congregation_id')))
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                }, fn ($query) => $query->orderBy('number'));

            $groups = $groups->paginate($request->integer('per_page', max($groups->count(), 1)));

            return $this->successResponse(
                new GroupCollection($groups),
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

    public function find(GroupFindRequest $request, $id)
    {
        try {
            $group = Group::with(['congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'assistant:id,first_name,middle_name,last_name,second_last_name'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new GroupResource($group),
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

    public function store(GroupStoreRequest $request)
    {
        try {
            $data = $request->validated();
            $group = DB::transaction(function () use ($data) {
                $group = new Group();
                $group->fill(Arr::only($data, $group->getFillable()));
                $group->congregation_id = Congregations::resolve($data['congregation_id'] ?? null);
                $group->save();
                if (array_key_exists('person_ids', $data) && $data['person_ids'] !== null) {
                    $ids = array_values(array_unique($data['person_ids']));
                    // Una persona en un solo grupo: se saca de los otros grupos
                    DB::table('model_has_people')->where('model_type', 'group')->where('model_id', '!=', $group->id)->whereIn('person_id', $ids)->delete();
                    $group->people()->sync($ids);
                }

                return $group;
            });

            return $this->successResponse(
                new GroupResource(Group::with(['congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'assistant:id,first_name,middle_name,last_name,second_last_name'])->findOrFail($group->id)),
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

    public function update(GroupUpdateRequest $request, $id)
    {
        try {
            $group = Group::findOrFail($id);
            $data = $request->validated();
            DB::transaction(function () use ($group, $data) {
                $group->fill(Arr::only($data, $group->getFillable()));
                $group->save();
                if (array_key_exists('person_ids', $data) && $data['person_ids'] !== null) {
                    $ids = array_values(array_unique($data['person_ids']));
                    // Una persona en un solo grupo: se saca de los otros grupos
                    DB::table('model_has_people')->where('model_type', 'group')->where('model_id', '!=', $group->id)->whereIn('person_id', $ids)->delete();
                    $group->people()->sync($ids);
                }
            });

            return $this->successResponse(
                new GroupResource(Group::with(['congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'assistant:id,first_name,middle_name,last_name,second_last_name'])->findOrFail($group->id)),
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

    public function delete(GroupDeleteRequest $request, $id)
    {
        try {
            $group = Group::findOrFail($id);
            $group->delete();

            return $this->successResponse(
                new GroupResource($group),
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

    public function restore(GroupRestoreRequest $request, $id)
    {
        try {
            $group = Group::withTrashed()->findOrFail($id);
            $group->restore();

            return $this->successResponse(
                new GroupResource(Group::with(['congregation:id,name', 'captain:id,first_name,middle_name,last_name,second_last_name', 'assistant:id,first_name,middle_name,last_name,second_last_name'])->findOrFail($group->id)),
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
