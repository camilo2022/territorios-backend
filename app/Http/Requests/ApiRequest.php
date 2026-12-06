<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Base de los FormRequest de la API: la autorización la hace el middleware `permission` de la ruta. */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Mensajes comunes en español (cada request agrega los suyos). */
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
            'regex' => 'El formato de :attribute no es válido.',
            'date' => 'El campo :attribute debe ser una fecha.',
            'different' => 'El :attribute debe ser distinto del capitán.',
        ];
    }

    /** Id del registro que se edita (rutas /update/{id}). */
    protected function recordId(): ?int
    {
        $id = $this->route('id');

        return $id === null ? null : (int) $id;
    }
}
