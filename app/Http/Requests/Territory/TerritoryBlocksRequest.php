<?php

namespace App\Http\Requests\Territory;

use App\Http\Requests\ApiRequest;
use App\Models\Territory;
use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;

/** PUT /territories/blocks/{id}: cambiar solo las manzanas del territorio (mismas reglas que al crear). */
class TerritoryBlocksRequest extends ApiRequest
{
    public function rules(): array
    {
        $territory = Territory::find($this->recordId());

        return [
            'block_ids' => ['present', 'array', 'min:1', 'max:'.TerritoryBlocks::MAX_BLOCKS, new AssignableBlocks($territory?->congregation_id, $territory?->id)],
            'block_ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return ['block_ids' => 'manzanas'];
    }
}
