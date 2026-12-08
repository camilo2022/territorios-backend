<?php

namespace App\Http\Requests\Congregation;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** PUT /congregations/users/{id}: usuarios asociados. */
class CongregationUsersRequest extends FormRequest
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
        return ['congregations.update'];
    }

    public function rules(): array
    {
        return ['user_ids' => ['present', 'array'], 'user_ids.*' => ['integer', 'exists:users,id']];
    }

    public function attributes(): array
    {
        return ['user_ids' => 'Usuarios'];
    }

    public function messages(): array
    {
        return [
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
