<?php

namespace App\Http\Requests\Territory;

use App\Models\Territory;
use App\Rules\AssignableBlocks;
use App\Services\TerritoryBlocks;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** PUT /territories/blocks/{id}: cambiar solo las manzanas del territorio (mismas reglas que al crear). */
class TerritoryBlocksRequest extends FormRequest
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
        return ['territories.update', 'territories.store'];
    }

    public function rules(): array
    {
        $territory = Territory::find($this->route('id'));

        return [
            'block_ids' => ['present', 'array', 'min:1', new AssignableBlocks($territory?->congregation_id, $territory?->id)],
            'block_ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return ['block_ids' => 'manzanas'];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
            'min.array' => 'El campo :attribute necesita al menos :min elemento(s).',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
