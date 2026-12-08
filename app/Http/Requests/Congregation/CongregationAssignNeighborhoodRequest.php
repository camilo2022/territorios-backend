<?php

namespace App\Http\Requests\Congregation;

use App\Models\Block;
use App\Models\Congregation;
use App\Models\Territory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * POST /congregations/assign_neighborhood/{id} {neighborhood_id, mode: all|partial, block_ids?}
 * Asigna un barrio a la congregación: todo (todas sus manzanas que no sean de otra congregación... si hay alguna de otra,
 * hay que escoger "parte del barrio") o solo las manzanas escogidas. Cada manzana es de UNA congregación a la vez.
 */
class CongregationAssignNeighborhoodRequest extends FormRequest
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
        return ['congregations.update'];
    }

    public function rules(): array
    {
        return [
            'neighborhood_id' => ['required', 'integer', Rule::exists('neighborhoods', 'id')->whereNull('deleted_at')],
            'mode' => ['required', 'in:all,partial'],
            'block_ids' => ['required_if:mode,partial', 'array'],
            'block_ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return ['neighborhood_id' => 'barrio', 'mode' => 'tipo de asignación', 'block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
            'block_ids.required_if' => 'Escoge en el mapa las manzanas de la parte del barrio.',
            'mode.in' => 'Escoge «Todo el barrio» o «Parte del barrio».',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $congregation = (int) $this->route('id');
            $hood = (int) $this->input('neighborhood_id');
            $all = Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $hood);
            $chosen = $this->input('mode') === 'all' ? (clone $all)->get() : (clone $all)->whereIn('id', (array) $this->input('block_ids'))->get();

            if ($this->input('mode') === 'partial' && $chosen->count() !== count(array_unique((array) $this->input('block_ids')))) {
                $v->errors()->add('block_ids', 'Alguna de las manzanas no existe o no es de este barrio.');

                return;
            }
            $foreign = $chosen->filter(fn ($b) => $b->congregation_id && (int) $b->congregation_id !== $congregation);
            if ($foreign->isNotEmpty()) {
                $owners = Congregation::whereIn('id', $foreign->pluck('congregation_id'))->pluck('name', 'id');
                $byOwner = $foreign->groupBy('congregation_id')->map(fn ($g, $id) => $owners[$id].': '.$g->pluck('code')->take(8)->implode(', ').($g->count() > 8 ? '…' : ''))->implode(' · ');
                $v->errors()->add('block_ids', ($this->input('mode') === 'all'
                    ? 'Parte de este barrio ya es de otra congregación; escoge «Parte del barrio». '
                    : 'Estas manzanas ya están asignadas a otra congregación. ').$byOwner);

                return;
            }
            // Las manzanas que la congregación suelta no pueden estar en sus territorios
            $released = (clone $all)->where('congregation_id', $congregation)->whereNotIn('id', $chosen->pluck('id'))->whereNotNull('territory_id')->get();
            if ($released->isNotEmpty()) {
                $numbers = Territory::withoutGlobalScopes()->whereIn('id', $released->pluck('territory_id'))->pluck('number')->implode(', ');
                $v->errors()->add('block_ids', "No puedes quitar manzanas que están en territorios ($numbers): " . $released->pluck('code')->take(10)->implode(', ').'.');
            }
        });
    }
}
