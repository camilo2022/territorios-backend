<?php

namespace App\Http\Requests\Outing;

use App\Http\Requests\ApiRequest;
use App\Models\Territory;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Validator;

/**
 * Salida semanal: día y hora, territorio (de una congregación del usuario), punto de encuentro, capitán y auxiliar.
 * El capitán y el auxiliar deben ser usuarios de la congregación del territorio.
 */
class StoreOutingRequest extends ApiRequest
{
    public function rules(): array
    {
        $territory = $this->input('territory_id');

        return [
            'scheduled_at' => ['required', 'date'],
            'territory_id' => ['required', 'integer', Scope::exists('territories')->whereNull('deleted_at')],
            'meeting_point_id' => ['nullable', 'integer', Scope::exists('meeting_points')],
            'captain_id' => ['required', 'integer', Scope::exists('users')->where('active', true)],
            'auxiliary_id' => ['nullable', 'integer', 'different:captain_id', Scope::exists('users')->where('active', true)],
            'status' => ['sometimes', 'in:scheduled,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'block_ids' => ['nullable', 'array'],
            'block_ids.*' => ['integer', Scope::exists('blocks')->where('territory_id', $territory)],
        ];
    }

    public function attributes(): array
    {
        return ['scheduled_at' => 'fecha y hora', 'territory_id' => 'territorio', 'meeting_point_id' => 'punto de encuentro', 'captain_id' => 'capitán', 'auxiliary_id' => 'auxiliar', 'notes' => 'notas', 'block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'territory_id.exists' => 'El territorio no existe o es de otra congregación.',
            'block_ids.*.exists' => 'Las manzanas deben ser del territorio de la salida.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $territory = Territory::withoutGlobalScopes()->find($this->input('territory_id'));
            $members = Congregations::pivot('user')->where('congregation_id', $territory?->congregation_id)->pluck('model_id')->map(fn ($id) => (int) $id)->all();
            foreach (['captain_id' => 'El capitán', 'auxiliary_id' => 'El auxiliar'] as $field => $label) {
                if ($this->filled($field) && ! in_array((int) $this->input($field), $members, true)) {
                    $v->errors()->add($field, "$label debe ser un usuario de la congregación del territorio.");
                }
            }
        });
    }
}
