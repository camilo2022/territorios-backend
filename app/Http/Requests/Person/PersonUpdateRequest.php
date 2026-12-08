<?php

namespace App\Http\Requests\Person;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar una persona (mismas reglas, ignorando su propio documento). */
class PersonUpdateRequest extends FormRequest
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
        return ['people.update', 'people.manage_group'];
    }

    private const LOCATIONS = ['country', 'department', 'city'];

    private function catalog(string $class)
    {
        return Rule::exists('subitems', 'id')->whereIn('item_id', \App\Models\Item::select('id')->where('name', $class::ITEM_NAME))->whereNull('deleted_at');
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'id' => ['required', 'integer', Rule::exists('people', 'id')],
            'congregation_id' => [Congregations::ids() ? 'nullable' : 'required', 'integer', Scope::exists('congregations')->whereNull('deleted_at')],
            'person_type_id' => ['nullable', 'integer', $this->catalog(PersonType::class)],
            'document_type_id' => ['nullable', 'integer', $this->catalog(DocumentType::class)],
            'document' => ['nullable', 'string', 'max:30', Rule::unique('people', 'document')->whereNull('deleted_at')->ignore($id)],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'second_last_name' => ['nullable', 'string', 'max:80'],
            'gender_id' => ['nullable', 'integer', $this->catalog(Gender::class)],
            'marital_status_id' => ['nullable', 'integer', $this->catalog(MaritalStatus::class)],
            'rank_id' => ['nullable', 'integer', $this->catalog(Rank::class)],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'baptism_date' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:birth_date'],
            'email' => ['nullable', 'email', 'max:150'],
            'dialing_country_id' => ['nullable', 'integer', Rule::exists('countries', 'id')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:30', 'required_with:dialing_country_id'],
            'nationality_id' => ['nullable', 'integer', Rule::exists('countries', 'id')->whereNull('deleted_at')],
            'birth_location_type' => ['nullable', 'required_with:birth_location_id', Rule::in(self::LOCATIONS)],
            'birth_location_id' => ['nullable', 'integer', 'required_with:birth_location_type'],
            'residence_location_type' => ['nullable', 'required_with:residence_location_id', Rule::in(self::LOCATIONS)],
            'residence_location_id' => ['nullable', 'integer', 'required_with:residence_location_type'],
            'residence_neighborhood_id' => ['nullable', 'integer', Rule::exists('neighborhoods', 'id')->whereNull('deleted_at')],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'group_id' => ['nullable', 'integer', Rule::exists('groups', 'id')->whereNull('deleted_at')],
            'assignment_ids' => ['nullable', 'array'],
            'assignment_ids.*' => ['integer', $this->catalog(Assignment::class)],
            'relatives' => ['nullable', 'array'],
            'relatives.*.person_id' => ['required', 'integer', 'distinct', Rule::exists('people', 'id')->whereNull('deleted_at')],
            'relatives.*.kinship_id' => ['nullable', 'integer', $this->catalog(Kinship::class)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            foreach (['birth', 'residence'] as $p) {
                $type = $this->input("{$p}_location_type");
                $locId = $this->input("{$p}_location_id");
                if ($type && $locId) {
                    $table = ['country' => 'countries', 'department' => 'departments', 'city' => 'cities'][$type] ?? null;
                    if ($table && ! \DB::table($table)->where('id', $locId)->exists()) {
                        $v->errors()->add("{$p}_location_id", 'El lugar escogido no existe.');
                    }
                }
            }
            if ($this->route('id') && collect($this->input('relatives', []))->contains(fn ($r) => (int) ($r['person_id'] ?? 0) === (int) $this->route('id'))) {
                $v->errors()->add('relatives', 'Una persona no puede ser familiar de sí misma.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'id' => 'identificador',
            'first_name' => 'primer nombre', 'middle_name' => 'segundo nombre', 'last_name' => 'primer apellido', 'second_last_name' => 'segundo apellido',
            'document' => 'documento', 'email' => 'correo', 'phone' => 'teléfono', 'dialing_country_id' => 'país del teléfono', 'birth_date' => 'fecha de nacimiento',
            'baptism_date' => 'fecha de bautismo', 'congregation_id' => 'congregación', 'group_id' => 'grupo', 'address' => 'dirección',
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
            'date' => 'El campo :attribute debe ser una fecha.',
            'document.unique' => 'Ya existe una persona con ese documento.',
            'baptism_date.after_or_equal' => 'El bautismo no puede ser antes del nacimiento.',
            'phone.required_with' => 'Escribe el número de teléfono.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
