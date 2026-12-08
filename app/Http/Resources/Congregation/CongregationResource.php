<?php

namespace App\Http\Resources\Congregation;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una congregación: `data.congregation` con los campos de `data.congregations[]` (sin has_audits). Cuando se pidió el detalle
 * (find, users, assign/unassign_neighborhood) el controlador agrega al modelo: neighborhoods [{id,name,city_id,color,center_lat,center_lng,notes,partial,
 * city,total_blocks_count,blocks_count,free_blocks_count}], users [{id,person_id,username,active}], territories_count, blocks_count y free_blocks_count.
 */
class CongregationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'congregation' => [
                'id' => $this->id,
                'code' => $this->code,
                'name' => $this->name,
                'city_id' => $this->city_id,
                'kingdom_hall_id' => $this->kingdom_hall_id,
                'weekday_meeting_day' => $this->weekday_meeting_day,
                'weekday_meeting_time' => $this->weekday_meeting_time,
                'weekend_meeting_day' => $this->weekend_meeting_day,
                'weekend_meeting_time' => $this->weekend_meeting_time,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'kingdom_hall' => $this->kingdomHall,
                'city' => $this->city,
                'neighborhoods_count' => $this->neighborhoods_count,
                'users_count' => $this->users_count,
                'territories_count' => $this->territories_count,
                'blocks_count' => $this->when(isset($this->blocks_count), fn () => $this->blocks_count),
                'free_blocks_count' => $this->when(isset($this->free_blocks_count), fn () => $this->free_blocks_count),
                'neighborhoods' => $this->when($this->relationLoaded('neighborhoods'), fn () => $this->neighborhoods),
                'users' => $this->when($this->relationLoaded('users'), fn () => $this->users),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
