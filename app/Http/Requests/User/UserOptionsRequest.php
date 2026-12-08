<?php

namespace App\Http\Requests\User;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Lista corta de usuarios activos (capitán o auxiliar) sin necesitar permisos de seguridad. */
class UserOptionsRequest extends FormRequest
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
        return ['users.all', 'outings.assign_captain'];
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'congregation_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['search' => 'Filtro de Busqueda.', 'congregation_id' => 'congregación'];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
