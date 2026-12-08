<?php

namespace App\Http\Controllers;

use App\Http\Requests\Person\PersonAllRequest;
use App\Http\Requests\Person\PersonDeleteRequest;
use App\Http\Requests\Person\PersonFindRequest;
use App\Http\Requests\Person\PersonOptionsRequest;
use App\Http\Requests\Person\PersonRestoreRequest;
use App\Http\Requests\Person\PersonStoreRequest;
use App\Http\Requests\Person\PersonUpdateRequest;
use App\Http\Resources\Person\PersonCollection;
use App\Http\Resources\Person\PersonResource;
use App\Models\Person;
use App\Services\NotificationService;
use App\Services\PermissionService;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Personas de la congregación. Los capitanes y subcapitanes (permiso people.manage_group) editan solo a su grupo. */
class PersonController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(PersonAllRequest $request)
    {
        try {
            $people = Person::with([
                'congregation:id,name', 'personType:id,name', 'documentType:id,name', 'gender:id,name', 'maritalStatus:id,name', 'rank:id,name',
                'dialingCountry:id,name,phone_code,emoji', 'nationality:id,name', 'assignments:id,name', 'groups:id,number,name',
                'birthLocation', 'residenceLocation', 'residenceNeighborhood:id,name', 'user:id,person_id,username,active',
            ])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->filled('congregation_id'), fn ($query) => $query->where('congregation_id', $request->input('congregation_id')))
                ->when($request->filled('rank_id'), fn ($query) => $query->where('rank_id', $request->input('rank_id')))
                ->when($request->filled('gender_id'), fn ($query) => $query->where('gender_id', $request->input('gender_id')))
                ->when($request->filled('group_id'), fn ($query) => $query->whereHas('groups', fn ($g) => $g->where('groups.id', $request->integer('group_id'))))
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                }, fn ($query) => $query->orderByDesc('id'));

            $people = $people->paginate($request->integer('per_page', max($people->count(), 1)));

            return $this->successResponse(
                new PersonCollection($people),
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

    public function find(PersonFindRequest $request, $id)
    {
        try {
            $person = Person::with([
                'congregation:id,name', 'personType:id,name', 'documentType:id,name', 'gender:id,name', 'maritalStatus:id,name', 'rank:id,name',
                'dialingCountry:id,name,phone_code,emoji', 'nationality:id,name', 'assignments:id,name', 'groups:id,number,name',
                'birthLocation', 'residenceLocation', 'residenceNeighborhood:id,name', 'user:id,person_id,username,active',
            ])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new PersonResource($person),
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

    public function store(PersonStoreRequest $request)
    {
        try {
            $data = $request->validated();
            $person = DB::transaction(function () use ($data, $request) {
                $person = new Person();
                $person->fill(Arr::only($data, Person::FIELDS));
                $person->save();
                if (array_key_exists('assignment_ids', $data)) {
                    $person->assignments()->sync($data['assignment_ids'] ?? []);
                }
                if (array_key_exists('group_id', $data)) {
                    // Una persona está en un solo grupo (el de su congregación)
                    $person->groups()->sync($data['group_id'] ? [$data['group_id'] => ['created_at' => now(), 'updated_at' => now()]] : []);
                }
                if (array_key_exists('relatives', $data)) {
                    $sync = [];
                    foreach ($data['relatives'] ?? [] as $r) {
                        $sync[$r['person_id']] = ['kinship_id' => $r['kinship_id'] ?? null, 'created_at' => now(), 'updated_at' => now()];
                    }
                    $person->relatives()->sync($sync);
                }

                app(NotificationService::class)->personCreated($person, $request->user());

                return $person;
            });

            return $this->successResponse(
                new PersonResource(Person::with([
                'congregation:id,name', 'personType:id,name', 'documentType:id,name', 'gender:id,name', 'maritalStatus:id,name', 'rank:id,name',
                'dialingCountry:id,name,phone_code,emoji', 'nationality:id,name', 'assignments:id,name', 'groups:id,number,name',
                'birthLocation', 'residenceLocation', 'residenceNeighborhood:id,name', 'user:id,person_id,username,active',
            ])->findOrFail($person->id)),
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

    public function update(PersonUpdateRequest $request, $id)
    {
        try {
            $person = Person::findOrFail($id);
            // Un capitán/subcapitán sin permiso general solo edita a las personas de su grupo
            if (! in_array('people.update', app(PermissionService::class)->names($request->user()), true)) {
                $me = $request->user()->person_id;
                $ok = $me && $person->groups()->where(fn ($g) => $g->where('captain_id', $me)->orWhere('assistant_id', $me))->exists();
                if (! $ok) {
                    throw new \DomainException('Solo puedes editar a las personas de tu grupo.');
                }
            }

            $data = $request->validated();
            DB::transaction(function () use ($person, $data) {
                $person->fill(Arr::only($data, Person::FIELDS));
                $person->save();
                if (array_key_exists('assignment_ids', $data)) {
                    $person->assignments()->sync($data['assignment_ids'] ?? []);
                }
                if (array_key_exists('group_id', $data)) {
                    // Una persona está en un solo grupo (el de su congregación)
                    $person->groups()->sync($data['group_id'] ? [$data['group_id'] => ['created_at' => now(), 'updated_at' => now()]] : []);
                }
                if (array_key_exists('relatives', $data)) {
                    $sync = [];
                    foreach ($data['relatives'] ?? [] as $r) {
                        $sync[$r['person_id']] = ['kinship_id' => $r['kinship_id'] ?? null, 'created_at' => now(), 'updated_at' => now()];
                    }
                    $person->relatives()->sync($sync);
                }
            });

            return $this->successResponse(
                new PersonResource(Person::with([
                'congregation:id,name', 'personType:id,name', 'documentType:id,name', 'gender:id,name', 'maritalStatus:id,name', 'rank:id,name',
                'dialingCountry:id,name,phone_code,emoji', 'nationality:id,name', 'assignments:id,name', 'groups:id,number,name',
                'birthLocation', 'residenceLocation', 'residenceNeighborhood:id,name', 'user:id,person_id,username,active',
            ])->findOrFail($person->id)),
                $this->getMessage('Success'),
                200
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

    public function delete(PersonDeleteRequest $request, $id)
    {
        try {
            $person = Person::findOrFail($id);
            // Un capitán/subcapitán sin permiso general solo edita a las personas de su grupo
            if (! in_array('people.update', app(PermissionService::class)->names($request->user()), true)) {
                $me = $request->user()->person_id;
                $ok = $me && $person->groups()->where(fn ($g) => $g->where('captain_id', $me)->orWhere('assistant_id', $me))->exists();
                if (! $ok) {
                    throw new \DomainException('Solo puedes editar a las personas de tu grupo.');
                }
            }

            $person->delete();

            return $this->successResponse(
                new PersonResource($person),
                $this->getMessage('Success'),
                200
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

    public function restore(PersonRestoreRequest $request, $id)
    {
        try {
            $person = Person::withTrashed()->findOrFail($id);
            $person->restore();

            return $this->successResponse(
                new PersonResource(Person::with([
                'congregation:id,name', 'personType:id,name', 'documentType:id,name', 'gender:id,name', 'maritalStatus:id,name', 'rank:id,name',
                'dialingCountry:id,name,phone_code,emoji', 'nationality:id,name', 'assignments:id,name', 'groups:id,number,name',
                'birthLocation', 'residenceLocation', 'residenceNeighborhood:id,name', 'user:id,person_id,username,active',
            ])->findOrFail($person->id)),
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

    /** Lista corta para escoger capitán, familiar o anfitrión de una salida: [{id, full_name, address, latitude, longitude}]. */
    public function options(PersonOptionsRequest $request)
    {
        try {
            $people = Person::search($request->input('search'))
                ->when($request->filled('congregation_id'), fn ($query) => $query->where('congregation_id', $request->input('congregation_id')))
                ->orderBy('first_name')->orderBy('last_name')->limit(500)
                ->get(['id', 'congregation_id', 'first_name', 'middle_name', 'last_name', 'second_last_name', 'address', 'latitude', 'longitude']);

            return $this->successResponse(
                $people->map(fn ($p) => ['id' => $p->id, 'full_name' => $p->full_name, 'address' => $p->address, 'latitude' => $p->latitude, 'longitude' => $p->longitude]),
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
