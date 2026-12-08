<?php

namespace App\Http\Requests\Outing;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Manzanas pendientes del ciclo abierto de un territorio (el id llega como {territory} en la ruta). */
class OutingPendingBlocksRequest extends FormRequest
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
        return ['outings.store', 'outings.update'];
    }

    public function rules(): array
    {
        return ['id' => ['required', 'integer', Rule::exists('territories', 'id')->whereNull('deleted_at')]];
    }

    public function attributes(): array
    {
        return ['id' => 'territorio'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('territory')]);
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
