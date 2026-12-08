<?php

namespace App\Http\Requests\Block;

use App\Models\Block;
use App\Rules\GeoJson;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar: mismas reglas que crear (la unicidad ignora el registro editado). */
class BlockUpdateRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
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
        return ['blocks.update'];
    }

    public function rules(): array
    {
        $hood = $this->input('neighborhood_id', $this->route('id') ? Block::find($this->route('id'))?->neighborhood_id : null);

        return [
            'id' => ['required', 'integer', Rule::exists('blocks', 'id')],
            'neighborhood_id' => ['required', Scope::exists('neighborhoods')],
            'code' => ['required', 'string', 'max:30', Rule::unique('blocks', 'code')->where('neighborhood_id', $hood)->ignore($this->route('id'))],
            'geometry' => ['nullable', new GeoJson(['Polygon', 'MultiPolygon'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator) {
            $block = \App\Models\Block::find($this->route('id'));
            if ($block && $block->territory_id && (int) $this->input('neighborhood_id') !== $block->neighborhood_id) {
                $validator->errors()->add('neighborhood_id', 'La manzana está en un territorio: quítala de allí antes de cambiarla de barrio.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'neighborhood_id' => 'Barrio', 'code' => 'Código', 'geometry' => 'Polígono', 'sort_order' => 'Orden', 'notes' => 'Notas'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
