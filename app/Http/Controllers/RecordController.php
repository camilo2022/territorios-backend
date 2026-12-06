<?php

namespace App\Http\Controllers;

use App\Models\PreachingRecord;
use App\Services\TerritoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Historial de registros de predicación (también permite registrar una salida que no estaba programada). */
class RecordController extends CrudController
{
    protected string $model = PreachingRecord::class;
    protected array $with = ['territory:id,number,name,color', 'captain:id,name', 'blocks.block:id,code'];
    protected array $search = ['observations', 'territory.number', 'territory.name', 'captain.name'];
    protected array $sortable = ['id', 'performed_on', 'created_at'];
    protected array $filters = ['territory_id', 'captain_id', 'completed'];

    public function __construct(private TerritoryService $service)
    {
    }

    protected function labels(): array
    {
        return [
            'territory_id' => 'Territorio', 'outing_id' => 'Salida', 'performed_on' => 'Fecha', 'completed' => 'Completado',
            'blocks' => 'Manzanas', 'blocks.*.block_id' => 'Manzana', 'blocks.*.status' => 'Estado de la manzana',
            'participants' => 'Participantes', 'duration_minutes' => 'Duración', 'observations' => 'Observaciones',
        ];
    }

    public function labelsPublic(): array
    {
        return $this->labels();
    }

    /** Reglas compartidas con POST /outings/record/{id}. */
    public static function recordRules(bool $withTerritory): array
    {
        return [
            'client_uuid' => ['nullable', 'uuid'],
            'outing_id' => ['nullable', 'exists:outings,id'],
            'territory_id' => [$withTerritory ? 'required_without:outing_id' : 'nullable', \App\Support\Scope::exists('territories')],
            'performed_on' => ['required', 'date', 'before_or_equal:today'],
            'completed' => ['required', 'boolean'],
            'blocks' => ['nullable', 'array'],
            'blocks.*.block_id' => ['required', 'integer', \App\Support\Scope::exists('blocks')],
            'blocks.*.status' => ['required', 'in:complete,partial'],
            'blocks.*.note' => ['nullable', 'string', 'max:255'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function rules(?Model $model): array
    {
        return self::recordRules(true);
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)
            ->when($request->filled('from'), fn ($q) => $q->whereDate('performed_on', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('performed_on', '<=', $request->input('to')));
    }

    public function store(Request $request)
    {
        try {
            $data = $this->validated($request, null);
            $record = $this->service->record($data, $request->user());

            return $this->successResponse($this->present($record->fresh($this->with)), 'Registro guardado.', 201);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    // Un registro ya afectó el avance y el ciclo: no se edita ni se borra desde la app
    public function update(Request $request, $id)
    {
        return $this->errorResponse(['message' => 'Un registro de predicación no se edita.'], 405);
    }

    public function delete(Request $request, $id)
    {
        return $this->errorResponse(['message' => 'Un registro de predicación no se elimina.'], 405);
    }

    public function restore(Request $request, $id)
    {
        return $this->errorResponse(['message' => 'No aplica.'], 405);
    }
}
