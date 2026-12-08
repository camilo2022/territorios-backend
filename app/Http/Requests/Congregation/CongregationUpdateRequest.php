<?php

namespace App\Http\Requests\Congregation;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar una congregación (mismas reglas que al crear, ignorando su propio nombre). */
class CongregationUpdateRequest extends FormRequest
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
        return [
            'id' => ['required', 'integer', Rule::exists('congregations', 'id')],
            'code' => ['required', 'string', 'max:20', Rule::unique('congregations', 'code')->whereNull('deleted_at')->ignore($this->route('id'))],
            'kingdom_hall_id' => ['nullable', 'integer', Rule::exists('kingdom_halls', 'id')->whereNull('deleted_at')],
            'weekday_meeting_day' => ['nullable', 'integer', 'between:0,6', 'required_with:weekday_meeting_time'],
            'weekday_meeting_time' => ['nullable', 'date_format:H:i', 'required_with:weekday_meeting_day'],
            'weekend_meeting_day' => ['nullable', 'integer', 'between:0,6', 'required_with:weekend_meeting_time'],
            'weekend_meeting_time' => ['nullable', 'date_format:H:i', 'required_with:weekend_meeting_day'],
            'name' => ['required', 'string', 'max:100', Rule::unique('congregations', 'name')->whereNull('deleted_at')->ignore($this->route('id'))],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'code' => 'código', 'kingdom_hall_id' => 'salón del reino', 'weekday_meeting_day' => 'día de reunión entre semana', 'weekday_meeting_time' => 'hora de reunión entre semana', 'weekend_meeting_day' => 'día de reunión del fin de semana', 'weekend_meeting_time' => 'hora de reunión del fin de semana', 'name' => 'nombre', 'city_id' => 'ciudad', 'user_ids' => 'usuarios'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'date' => 'El campo :attribute debe ser una fecha.',
            'code.unique' => 'Ya existe una congregación con ese código.',
            'name.unique' => 'Ya existe una congregación con ese nombre.',
            'city_id.exists' => 'La ciudad escogida no existe.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
