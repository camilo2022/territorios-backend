<?php

namespace App\Http\Controllers;

use App\Http\Requests\Record\RecordAllRequest;
use App\Http\Requests\Record\RecordFindRequest;
use App\Http\Requests\Record\RecordStoreRequest;
use App\Http\Resources\Record\RecordCollection;
use App\Http\Resources\Record\RecordResource;
use App\Models\PreachingRecord;
use App\Services\TerritoryService;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/** Historial de registros de predicación (también permite registrar una salida que no estaba programada). */
class RecordController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    public function all(RecordAllRequest $request)
    {
        try {
            $records = PreachingRecord::with(['territory:id,number,name,color', 'captain:id,first_name,middle_name,last_name,second_last_name', 'blocks.block:id,code'])
                ->when($request->filled('territory_id'), fn ($query) => $query->where('territory_id', $request->input('territory_id')))
                ->when($request->filled('captain_id'), fn ($query) => $query->where('captain_id', $request->input('captain_id')))
                ->when($request->filled('completed'), fn ($query) => $query->where('completed', $request->input('completed')))
                ->when($request->filled('from'), fn ($query) => $query->whereDate('performed_on', '>=', $request->input('from')))
                ->when($request->filled('to'), fn ($query) => $query->whereDate('performed_on', '<=', $request->input('to')))
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $records = $records->paginate($request->integer('per_page', max($records->count(), 1)));

            return $this->successResponse(
                new RecordCollection($records),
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

    public function find(RecordFindRequest $request, $id)
    {
        try {
            $record = PreachingRecord::with(['territory:id,number,name,color', 'captain:id,first_name,middle_name,last_name,second_last_name', 'blocks.block:id,code'])->withTrashed()->findOrFail($id);

            return $this->successResponse(
                new RecordResource($record),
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

    // Un registro ya afectó el avance y el ciclo: no se edita ni se borra desde la app (solo all, find y store)
    public function store(RecordStoreRequest $request)
    {
        try {
            $record = $this->service->record($request->validated(), $request->user());

            $record->load(['territory:id,number,name,color', 'captain:id,first_name,middle_name,last_name,second_last_name', 'blocks.block:id,code']);

            return $this->successResponse(
                new RecordResource($record),
                'Registro guardado.',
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
}
