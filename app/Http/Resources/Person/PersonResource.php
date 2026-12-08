<?php

namespace App\Http\Resources\Person;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una persona: `data.person` con los mismos campos que cada elemento de `data.people[]` (sin has_audits) y además
 * relatives [{person_id, full_name, kinship_id}] (familiares a cargo) y head ({id, first_name, last_name, kinship_id} | null, el cabeza de familia). Campos: id, has_audits, congregation_id, person_type_id, document_type_id, document, first_name, middle_name,
 * last_name, second_last_name, full_name (calculado), gender_id, marital_status_id, rank_id, birth_date (Y-m-d), baptism_date (Y-m-d),
 * email, dialing_country_id, phone, phone_code (calculado), nationality_id, birth_location_type/id, residence_location_type/id,
 * residence_neighborhood_id, address, latitude, longitude, created_at/updated_at/deleted_at (Y-m-d H:i:s),
 * y las relaciones congregation, person_type, document_type, gender, marital_status, rank, dialing_country, nationality,
 * assignments, groups, birth_location, residence_location, residence_neighborhood, user (null si no se cargó).
 */
class PersonResource extends JsonResource
{
    public function toArray($request)
    {
        $this->resource->loadMissing('relatives:id,first_name,middle_name,last_name,second_last_name');
        $head = \DB::table('model_has_people')->join('people', 'people.id', '=', 'model_has_people.model_id')
            ->where('model_has_people.model_type', 'person')->where('model_has_people.person_id', $this->id)
            ->first(['people.id', 'people.first_name', 'people.last_name', 'model_has_people.kinship_id']);

        return [
            'person' => [
                'id' => $this->id,
                'congregation_id' => $this->congregation_id,
                'person_type_id' => $this->person_type_id,
                'document_type_id' => $this->document_type_id,
                'document' => $this->document,
                'first_name' => $this->first_name,
                'middle_name' => $this->middle_name,
                'last_name' => $this->last_name,
                'second_last_name' => $this->second_last_name,
                'full_name' => $this->full_name,
                'gender_id' => $this->gender_id,
                'marital_status_id' => $this->marital_status_id,
                'rank_id' => $this->rank_id,
                'birth_date' => $this->birth_date?->format('Y-m-d'),
                'baptism_date' => $this->baptism_date?->format('Y-m-d'),
                'email' => $this->email,
                'dialing_country_id' => $this->dialing_country_id,
                'phone' => $this->phone,
                'phone_code' => $this->phone_code,
                'nationality_id' => $this->nationality_id,
                'birth_location_type' => $this->birth_location_type,
                'birth_location_id' => $this->birth_location_id,
                'residence_location_type' => $this->residence_location_type,
                'residence_location_id' => $this->residence_location_id,
                'residence_neighborhood_id' => $this->residence_neighborhood_id,
                'address' => $this->address,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'congregation' => $this->congregation,
                'person_type' => $this->personType,
                'document_type' => $this->documentType,
                'gender' => $this->gender,
                'marital_status' => $this->maritalStatus,
                'rank' => $this->rank,
                'dialing_country' => $this->dialingCountry,
                'nationality' => $this->nationality,
                'assignments' => $this->assignments,
                'groups' => $this->groups,
                'birth_location' => $this->birthLocation,
                'residence_location' => $this->residenceLocation,
                'residence_neighborhood' => $this->residenceNeighborhood,
                'user' => $this->user,
                'relatives' => $this->relatives->map(fn ($r) => ['person_id' => $r->id, 'full_name' => $r->full_name, 'kinship_id' => $r->pivot->kinship_id])->values(),
                'head' => $head,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
