<?php

namespace App\Http\Controllers;

use App\Models\DoNotVisit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class DoNotVisitController extends CrudController
{
    protected string $model = DoNotVisit::class;
    protected array $with = ['territory:id,number,name', 'block:id,code'];
    protected array $search = ['address', 'reason', 'territory.number'];
    protected array $sortable = ['id', 'address', 'noted_on', 'created_at'];
    protected array $filters = ['territory_id', 'block_id', 'active'];

    protected function labels(): array
    {
        return ['territory_id' => 'Territorio', 'block_id' => 'Manzana', 'address' => 'Dirección', 'reason' => 'Motivo', 'noted_on' => 'Fecha', 'active' => 'Activo'];
    }

    protected function rules(?Model $model): array
    {
        $territory = request('territory_id', $model?->territory_id);

        return [
            'territory_id' => ['required', \App\Support\Scope::exists('territories')],
            'block_id' => ['nullable', \App\Support\Scope::exists('blocks')->where('territory_id', $territory)],
            'address' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
            'noted_on' => ['nullable', 'date'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
