<?php

namespace App\Http\Requests\Group;

use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class GroupUpdateRequest extends FormRequest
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
        return ['groups.update'];
    }

    public function rules(): array
    {
        try {
            $congregation = Congregations::resolve($this->input('congregation_id')) ?? $this->integer('congregation_id');
        } catch (\DomainException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['congregation_id' => [$e->getMessage()]]);
        }
        $person = Rule::exists('people', 'id')->where('congregation_id', $congregation)->whereNull('deleted_at');

        return [
            'id' => ['required', 'integer', Rule::exists('groups', 'id')],
            'congregation_id' => [Congregations::ids() ? 'nullable' : 'required', 'integer', Scope::exists('congregations')->whereNull('deleted_at')],
            'number' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('groups', 'number')->where('congregation_id', $congregation)->whereNull('deleted_at')->ignore($this->route('id'))],
            'name' => ['nullable', 'string', 'max:100'],
            'captain_id' => ['nullable', 'integer', $person],
            'assistant_id' => ['nullable', 'integer', 'different:captain_id', $person],
            'person_ids' => ['nullable', 'array'],
            'person_ids.*' => ['integer', $person],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'number' => 'número', 'name' => 'nombre', 'captain_id' => 'capitán', 'assistant_id' => 'subcapitán', 'person_ids' => 'personas'];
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
            'different' => 'El :attribute debe ser distinto del capitán.',
            'number.unique' => 'Ya existe un grupo con ese número en la congregación.',
            'captain_id.exists' => 'El capitán debe ser una persona de la congregación.',
            'assistant_id.exists' => 'El subcapitán debe ser una persona de la congregación.',
            'assistant_id.different' => 'El subcapitán debe ser distinto del capitán.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
