<?php

namespace App\Http\Requests\Territory;

use App\Models\Territory;
use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;
use Illuminate\Validation\Rule;

/** Editar un territorio: la congregación no cambia; si vienen manzanas, las mismas reglas que al crear. */
class UpdateTerritoryRequest extends StoreTerritoryRequest
{
    public function rules(): array
    {
        $territory = Territory::find($this->recordId());
        $congregation = $territory?->congregation_id;

        return [
            'block_ids' => ['nullable', 'array', 'min:1', 'max:'.TerritoryBlocks::MAX_BLOCKS, new AssignableBlocks($congregation, $territory?->id)],
            'block_ids.*' => ['integer'],
            'number' => ['required', 'string', 'max:20', Rule::unique('territories', 'number')->where('congregation_id', $congregation)->whereNull('deleted_at')->ignore($territory?->id)],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', new \App\Rules\HexColor],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
