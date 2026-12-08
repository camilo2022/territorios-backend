<?php

namespace App\Http\Requests\Person;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Lista corta de personas para escoger capitán, familiar o anfitrión (filtro opcional search y congregation_id). */
class PersonOptionsRequest extends FormRequest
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
        return ['people.all', 'outings.store', 'outings.update', 'groups.store', 'groups.update'];
    }

    public function rules(): array
    {
        return ['search' => ['nullable', 'string'], 'congregation_id' => ['nullable', 'integer']];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
