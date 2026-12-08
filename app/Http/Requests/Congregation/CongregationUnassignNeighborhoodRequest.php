<?php

namespace App\Http\Requests\Congregation;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** DELETE /congregations/unassign_neighborhood/{id}?neighborhood_id=: barrio que se quita de la congregación. */
class CongregationUnassignNeighborhoodRequest extends FormRequest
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
        return ['neighborhood_id' => ['required', 'integer']];
    }

    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator) {
            $has = \App\Models\Block::withoutGlobalScopes()->whereNull('deleted_at')->where('neighborhood_id', $this->integer('neighborhood_id'))->where('congregation_id', $this->route('id'))->whereNotNull('territory_id')->exists();
            if ($has) {
                $validator->errors()->add('neighborhood_id', 'No se puede quitar un barrio con manzanas en territorios de la congregación: quita primero esas manzanas de sus territorios.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['neighborhood_id' => 'barrio'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
