<?php

namespace App\Http\Requests\KingdomHall;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Salón del reino: nombre, barrio (de ahí salen ciudad, departamento y país), dirección y ubicación. */
class KingdomHallStoreRequest extends FormRequest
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
        return ['kingdom_halls.store'];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'neighborhood_id' => ['required', 'integer', Rule::exists('neighborhoods', 'id')->whereNull('deleted_at')],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'neighborhood_id' => 'barrio', 'address' => 'dirección', 'latitude' => 'latitud', 'longitude' => 'longitud'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
        ];
    }
}
