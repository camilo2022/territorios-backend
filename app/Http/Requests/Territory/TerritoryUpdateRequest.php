<?php

namespace App\Http\Requests\Territory;

use App\Models\Territory;
use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar un territorio: la congregación no cambia; si vienen manzanas, las mismas reglas que al crear. */
class TerritoryUpdateRequest extends FormRequest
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
        return ['territories.update'];
    }

    public function rules(): array
    {
        $territory = Territory::find($this->route('id'));
        $congregation = $territory?->congregation_id;

        return [
            'id' => ['required', 'integer', Rule::exists('territories', 'id')],
            'block_ids' => ['nullable', 'array', 'min:1', new AssignableBlocks($congregation, $territory?->id)],
            'block_ids.*' => ['integer'],
            'number' => ['required', 'string', 'max:20', Rule::unique('territories', 'number')->where('congregation_id', $congregation)->whereNull('deleted_at')->ignore($territory?->id)],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', new \App\Rules\HexColor],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'number' => 'número', 'name' => 'nombre', 'color' => 'color', 'congregation_id' => 'congregación', 'notes' => 'notas', 'block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'min.array' => 'El campo :attribute necesita al menos :min elemento(s).',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'number.unique' => 'Ya existe un territorio con ese número en la congregación.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
