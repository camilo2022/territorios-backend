<?php

namespace App\Http\Requests\Audit;

use App\Models\Block;
use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\City;
use App\Models\Congregation;
use App\Models\Country;
use App\Models\Department;
use App\Models\Group;
use App\Models\KingdomHall;
use App\Models\Module;
use App\Models\Neighborhood;
use App\Models\Outing;
use App\Models\Permission;
use App\Models\Person;
use App\Models\PreachingRecord;
use App\Models\Role;
use App\Models\Submodule;
use App\Models\Territory;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Historial de un registro (/{modelo}/audit/{id}): el permiso depende del modelo de la ruta. */
class AuditFindRequest extends FormRequest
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
        $permissions = [
            User::class => 'users.audit',
            Role::class => 'authorization.roles.audit',
            Permission::class => 'authorization.permissions.audit',
            Module::class => 'navegation.modules.audit',
            Submodule::class => 'navegation.submodules.audit',
            Person::class => 'people.audit',
            Group::class => 'groups.audit',
            KingdomHall::class => 'kingdom_halls.audit',
            Gender::class => 'genders.audit',
            MaritalStatus::class => 'marital_statuses.audit',
            Kinship::class => 'kinships.audit',
            Rank::class => 'ranks.audit',
            Assignment::class => 'assignments.audit',
            PersonType::class => 'person_types.audit',
            DocumentType::class => 'document_types.audit',
            Country::class => 'countries.audit',
            Department::class => 'departments.audit',
            City::class => 'cities.audit',
            Neighborhood::class => 'neighborhoods.audit',
            Congregation::class => 'congregations.audit',
            Territory::class => 'territories.audit',
            Block::class => 'blocks.audit',
            Outing::class => 'outings.audit',
            PreachingRecord::class => 'records.audit',
        ];

        return [$permissions[$this->route('model')] ?? 'audits.all'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
