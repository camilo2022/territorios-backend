<?php

namespace App\Http\Controllers;

use App\Models\MeetingPoint;
use App\Rules\GeoJson;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** El punto de encuentro se guarda como GeoJSON Point [lng, lat]; la app puede enviar `location` (GeoJSON) o `latitude` y `longitude`. */
class MeetingPointController extends CrudController
{
    protected string $model = MeetingPoint::class;
    protected array $search = ['name', 'address'];
    protected array $filters = ['congregation_id'];
    protected array $sortable = ['id', 'name', 'created_at'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'address' => 'Dirección', 'location' => 'Ubicación', 'latitude' => 'Latitud', 'longitude' => 'Longitud', 'notes' => 'Notas'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'congregation_id' => [\App\Support\Congregations::ids() || $model ? 'nullable' : 'required', 'exists:congregations,id'],
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', new GeoJson(['Point'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        unset($data['congregation_id']);
        if (! $model) {
            $data['congregation_id'] = \App\Support\Congregations::resolve($request->input('congregation_id'));
        }
        $point = Geo::normalize($data['location'] ?? null);
        if (! $point && isset($data['latitude'], $data['longitude'])) {
            $point = ['type' => 'Point', 'coordinates' => [(float) $data['longitude'], (float) $data['latitude']]];
        }
        if ($point) {
            $data['location'] = $point;
            [$data['latitude'], $data['longitude']] = Geo::centroid($point);
        } else {
            $data['location'] = $data['latitude'] = $data['longitude'] = null;
        }

        return $data;
    }
}
