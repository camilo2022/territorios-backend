<?php

namespace App\Http\Resources\Person;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de personas: `data.people[]` + `data.meta.pagination`.
 * Cada persona: id, has_audits, congregation_id, person_type_id, document_type_id, document, first_name, middle_name,
 * last_name, second_last_name, full_name (calculado), gender_id, marital_status_id, rank_id, birth_date (Y-m-d), baptism_date (Y-m-d),
 * email, dialing_country_id, phone, phone_code (calculado), nationality_id, birth_location_type/id, residence_location_type/id,
 * residence_neighborhood_id, address, latitude, longitude, created_at/updated_at/deleted_at (Y-m-d H:i:s),
 * y las relaciones congregation, person_type, document_type, gender, marital_status, rank, dialing_country, nationality,
 * assignments, groups, birth_location, residence_location, residence_neighborhood, user (null si no se cargó).
 */
class PersonCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Person::class, $this->collection->pluck('id')->all());
        return [
            'people' => $this->collection->map(function ($person) use ($audited) {
                return [
                    'has_audits' => isset($audited[$person->id]),
                    'id' => $person->id,
                    'congregation_id' => $person->congregation_id,
                    'person_type_id' => $person->person_type_id,
                    'document_type_id' => $person->document_type_id,
                    'document' => $person->document,
                    'first_name' => $person->first_name,
                    'middle_name' => $person->middle_name,
                    'last_name' => $person->last_name,
                    'second_last_name' => $person->second_last_name,
                    'full_name' => $person->full_name,
                    'gender_id' => $person->gender_id,
                    'marital_status_id' => $person->marital_status_id,
                    'rank_id' => $person->rank_id,
                    'birth_date' => $person->birth_date?->format('Y-m-d'),
                    'baptism_date' => $person->baptism_date?->format('Y-m-d'),
                    'email' => $person->email,
                    'dialing_country_id' => $person->dialing_country_id,
                    'phone' => $person->phone,
                    'phone_code' => $person->phone_code,
                    'nationality_id' => $person->nationality_id,
                    'birth_location_type' => $person->birth_location_type,
                    'birth_location_id' => $person->birth_location_id,
                    'residence_location_type' => $person->residence_location_type,
                    'residence_location_id' => $person->residence_location_id,
                    'residence_neighborhood_id' => $person->residence_neighborhood_id,
                    'address' => $person->address,
                    'latitude' => $person->latitude,
                    'longitude' => $person->longitude,
                    'created_at' => $this->formatDate($person->created_at),
                    'updated_at' => $this->formatDate($person->updated_at),
                    'deleted_at' => $this->formatDate($person->deleted_at),
                    'congregation' => $person->congregation,
                    'person_type' => $person->personType,
                    'document_type' => $person->documentType,
                    'gender' => $person->gender,
                    'marital_status' => $person->maritalStatus,
                    'rank' => $person->rank,
                    'dialing_country' => $person->dialingCountry,
                    'nationality' => $person->nationality,
                    'assignments' => $person->assignments,
                    'groups' => $person->groups,
                    'birth_location' => $person->birthLocation,
                    'residence_location' => $person->residenceLocation,
                    'residence_neighborhood' => $person->residenceNeighborhood,
                    'user' => $person->user,
                ];
            }),
            'meta' => [
                'pagination' => $this->paginationMeta(),
            ],
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }

    protected function paginationMeta()
    {
        return [
            'total' => $this->total(),
            'count' => $this->count(),
            'per_page' => $this->perPage(),
            'current_page' => $this->currentPage(),
            'total_pages' => $this->lastPage(),
        ];
    }
}
