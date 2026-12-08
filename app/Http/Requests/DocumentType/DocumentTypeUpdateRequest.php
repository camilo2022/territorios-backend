<?php

namespace App\Http\Requests\DocumentType;

use App\Models\Catalogs\DocumentType;
use App\Models\Item;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class DocumentTypeUpdateRequest extends FormRequest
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
        return ['document_types.update'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('subitems', 'id')],
            'name' => ['required', 'string', 'max:150', Rule::unique('subitems', 'name')->whereIn('item_id', Item::select('id')->where('name', DocumentType::ITEM_NAME))->whereNull('deleted_at')->ignore($this->route('id'))],
            'description' => ['nullable', 'string', 'max:500'],
            'related_ids' => ['nullable', 'array'],
            'related_ids.*' => ['integer', Rule::exists('subitems', 'id')->whereIn('item_id', Item::select('id')->where('name', \App\Models\Catalogs\PersonType::ITEM_NAME))->whereNull('deleted_at')],
        ];
    }

    public function attributes(): array
    {
        return [
            'id' => 'identificador',
            'name' => 'nombre',
            'description' => 'descripción',
            'related_ids' => 'tipos de persona',
        ];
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
            'name.unique' => 'Ya existe un valor con ese nombre en el catálogo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
