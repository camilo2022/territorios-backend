<?php

namespace App\Http\Requests\Outing;

use App\Models\Territory;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Salida semanal: día y hora, territorio (de una congregación del usuario), capitán, auxiliar y hermano anfitrión (su dirección es el lugar de la salida).
 * El capitán y el auxiliar deben ser usuarios de la congregación del territorio.
 */
class OutingStoreRequest extends FormRequest
{
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Error de validación.',
            'attributes' => $this->attributes(),
            'errors' => $validator->errors()
        ], 422));
    }

    public function authorize(): bool
    {
        return app(PermissionService::class)->authorize($this->user(), $this->permissions());
    }

    public function permissions(): array
    {
        return ['outings.store'];
    }

    public function rules(): array
    {
        $territory = $this->input('territory_id');

        return [
            'scheduled_at' => ['required', 'date'],
            'territory_id' => ['required', 'integer', Scope::exists('territories')->whereNull('deleted_at')],
            'captain_id' => ['required', 'integer', Rule::exists('people', 'id')->whereNull('deleted_at')],
            'auxiliary_id' => ['nullable', 'integer', 'different:captain_id', Rule::exists('people', 'id')->whereNull('deleted_at')],
            'host_person_id' => ['nullable', 'integer', Rule::exists('people', 'id')->whereNull('deleted_at')], // lugar: casa de este hermano
            'status' => ['sometimes', 'in:scheduled,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'block_ids' => ['nullable', 'array'],
            'block_ids.*' => ['integer', Scope::exists('blocks')->where('territory_id', $territory)],
        ];
    }

    public function attributes(): array
    {
        return ['scheduled_at' => 'fecha y hora', 'territory_id' => 'territorio', 'captain_id' => 'capitán', 'host_person_id' => 'hermano anfitrión', 'auxiliary_id' => 'auxiliar', 'notes' => 'notas', 'block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'date' => 'El campo :attribute debe ser una fecha.',
            'different' => 'El :attribute debe ser distinto del capitán.',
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
            $congregation = $territory?->congregation_id;
            foreach (['captain_id' => 'El capitán', 'auxiliary_id' => 'El auxiliar', 'host_person_id' => 'El hermano anfitrión'] as $field => $label) {
                if ($this->filled($field) && ! \App\Models\Person::withoutGlobalScopes()->where('id', $this->input($field))->where('congregation_id', $congregation)->exists()) {
                    $v->errors()->add($field, "$label debe ser una persona de la congregación del territorio.");
                }
            }
            if ($this->filled('captain_id') && ! \App\Models\User::where('person_id', $this->input('captain_id'))->where('active', true)->exists()) {
                $v->errors()->add('captain_id', 'El capitán necesita un usuario activo para ver sus salidas en la app.');
            }
        });
    }
}
