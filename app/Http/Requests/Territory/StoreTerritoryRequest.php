<?php

namespace App\Http\Requests\Territory;

use App\Http\Requests\ApiRequest;
use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;

/**
 * Crear un territorio: en una congregación del usuario (o la que escoja la administración global), con 1 a 5 manzanas
 * contiguas asignadas a esa congregación y que no estén en otro territorio.
 */
class StoreTerritoryRequest extends ApiRequest
{
    protected function congregationId(): ?int
    {
        return Congregations::ids() ? Congregations::resolve($this->input('congregation_id')) : ($this->filled('congregation_id') ? (int) $this->input('congregation_id') : null);
    }

    public function rules(): array
    {
        $congregation = $this->congregationId();

        return [
            'congregation_id' => [Congregations::ids() ? 'nullable' : 'required', Scope::exists('congregations')],
            'block_ids' => ['required', 'array', 'min:1', 'max:'.TerritoryBlocks::MAX_BLOCKS, new AssignableBlocks($congregation)],
            'block_ids.*' => ['integer'],
            'number' => ['required', 'string', 'max:20', Rule::unique('territories', 'number')->where('congregation_id', $congregation)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', new \App\Rules\HexColor],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['number' => 'número', 'name' => 'nombre', 'color' => 'color', 'congregation_id' => 'congregación', 'notes' => 'notas', 'block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return parent::messages() + ['number.unique' => 'Ya existe un territorio con ese número en la congregación.'];
    }
}
