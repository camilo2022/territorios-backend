<?php

namespace App\Http\Requests\Outing;

use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** El capitán registra lo trabajado en una salida (el territorio sale de la salida). */
class OutingRecordRequest extends FormRequest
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
        return ['outings.record'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('outings', 'id')->whereNull('deleted_at')],
            'client_uuid' => ['nullable', 'uuid'],
            'outing_id' => ['nullable', 'exists:outings,id'],
            'territory_id' => ['nullable', Scope::exists('territories')],
            'performed_on' => ['required', 'date', 'before_or_equal:today'],
            'completed' => ['required', 'boolean'],
            'not_preached' => ['nullable', 'boolean'], // la salida se hizo pero no se predicó (sin manzanas)
            'blocks' => ['nullable', 'array'],
            'blocks.*.block_id' => ['required', 'integer', Scope::exists('blocks')],
            'blocks.*.status' => ['required', 'in:complete,partial'],
            'blocks.*.note' => ['nullable', 'string', 'max:255'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id' => 'identificador', 'territory_id' => 'Territorio', 'outing_id' => 'Salida', 'performed_on' => 'Fecha', 'completed' => 'Completado',
            'blocks' => 'Manzanas', 'blocks.*.block_id' => 'Manzana', 'blocks.*.status' => 'Estado de la manzana',
            'participants' => 'Participantes', 'duration_minutes' => 'Duración', 'observations' => 'Observaciones',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'min.array' => 'El campo :attribute necesita al menos :min elemento(s).',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
