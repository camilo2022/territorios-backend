<?php

namespace App\Http\Requests\Territory;

use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/**
 * Crear un territorio: en una congregación del usuario (o la que escoja la administración global), con las manzanas que escoja (sin límite)
 * contiguas asignadas a esa congregación y que no estén en otro territorio.
 */
class TerritoryStoreRequest extends FormRequest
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
        return ['territories.store'];
    }

    protected function congregationId(): ?int
    {
        try {
            return Congregations::ids() ? Congregations::resolve($this->input('congregation_id')) : ($this->filled('congregation_id') ? (int) $this->input('congregation_id') : null);
        } catch (\DomainException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['congregation_id' => [$e->getMessage()]]);
        }
    }

    public function rules(): array
    {
        $congregation = $this->congregationId();

        return [
            'congregation_id' => [Congregations::ids() ? 'nullable' : 'required', Scope::exists('congregations')],
            'block_ids' => ['required', 'array', 'min:1', new AssignableBlocks($congregation)],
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
}
