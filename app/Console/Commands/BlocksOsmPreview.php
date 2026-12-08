<?php

namespace App\Console\Commands;

use App\Models\Neighborhood;
use App\Services\Osm\OsmBlockImporter;
use Illuminate\Console\Command;

/**
 * Vista previa (no guarda nada) de las manzanas de OpenStreetMap de varias ciudades, en un GeoJSON para revisar en un mapa:
 * `manzanas` con su número de edificios (buildings = 0 → posible lote, cancha o zona sin casas) y `descartadas` (calles
 * cerradas que no parecen manzana). Es reanudable por barrio (cache de Overpass) y no repite cuadras de barrios vecinos.
 */
class BlocksOsmPreview extends Command
{
    protected $signature = 'blocks:osm-preview
        {--city=* : ciudades (nombre)}
        {--radius=0.005 : medio lado del cuadro en grados si el barrio no tiene contorno}
        {--pause=3 : segundos entre consultas}
        {--limit=0 : máximo de barrios (0 = todos)}
        {--retry-errors : solo reintenta los barrios que fallaron (state.errors) y aún no están hechos}
        {--out= : carpeta de salida (por defecto storage/app/osm-preview)}';

    protected $description = 'Genera un GeoJSON de vista previa de manzanas (con edificios) sin guardar en la base';

    public function handle(OsmBlockImporter $importer): int
    {
        $cities = (array) $this->option('city') ?: ['Cúcuta', 'Puerto Santander'];
        $radius = max(0.001, min(0.02, (float) $this->option('radius')));
        $dir = $this->option('out') ?: storage_path('app/osm-preview');
        @mkdir($dir, 0775, true);
        $stateFile = $dir.'/state.json';
        $state = is_file($stateFile) ? json_decode(file_get_contents($stateFile), true) : ['features' => [], 'rejected' => [], 'done' => [], 'errors' => []];

        $zones = Neighborhood::withoutGlobalScopes()->whereNull('deleted_at')->whereNotNull('center_lat')
            ->whereHas('city', fn ($q) => $q->whereIn('name', $cities))->with('city:id,name')->orderBy('city_id')->orderBy('id')->get();
        $this->info('Barrios a revisar: '.$zones->count());
        $n = 0;
        foreach ($zones as $zone) {
            if (isset($state['done'][$zone->id])) {
                unset($state['errors'][$zone->id]); // error viejo ya resuelto
                continue;
            }
            if ($this->option('retry-errors') && ! isset($state['errors'][$zone->id])) {
                continue;
            }
            if (($l = (int) $this->option('limit')) && $n >= $l) {
                break;
            }
            $bbox = OsmBlockImporter::bboxOf($zone->geometry) ?? [(float) $zone->center_lat - $radius, (float) $zone->center_lng - $radius, (float) $zone->center_lat + $radius, (float) $zone->center_lng + $radius];
            try {
                $r = $importer->preview($zone, $zone->geometry ? null : $bbox, ['buildings' => true]);
                $new = 0;
                foreach ($r['blocks']['features'] as $f) {
                    $ref = $f['properties']['ref'];
                    if (! isset($state['features'][$ref])) {
                        $state['features'][$ref] = $f;
                        $new++;
                    }
                }
                foreach ($r['rejected']['features'] as $f) {
                    $state['rejected'][] = $f;
                }
                $state['done'][$zone->id] = $new;
                unset($state['errors'][$zone->id]);
                $this->line("[{$zone->city?->name}] {$zone->name}: +$new manzanas");
            } catch (\Throwable $e) {
                $state['errors'][$zone->id] = mb_substr($e->getMessage(), 0, 100);
                $this->warn("[{$zone->city?->name}] {$zone->name}: ".mb_substr($e->getMessage(), 0, 90));
            }
            $n++;
            if ($n % 10 === 0) {
                file_put_contents($stateFile, json_encode($state));
                $this->write($dir, $state);
            }
            sleep((int) $this->option('pause'));
        }
        file_put_contents($stateFile, json_encode($state));
        $this->write($dir, $state);
        $this->info('Manzanas: '.count($state['features']).' · descartadas: '.count($state['rejected'])." · carpeta: $dir");

        return self::SUCCESS;
    }

    private function write(string $dir, array $state): void
    {
        $features = array_values($state['features']);
        file_put_contents($dir.'/manzanas-preview.geojson', json_encode(['type' => 'FeatureCollection', 'features' => $features]));
        file_put_contents($dir.'/manzanas-sin-casas.geojson', json_encode(['type' => 'FeatureCollection', 'features' => array_values(array_filter($features, fn ($f) => ($f['properties']['buildings'] ?? 1) === 0))]));
        file_put_contents($dir.'/descartadas.geojson', json_encode(['type' => 'FeatureCollection', 'features' => $state['rejected']]));
    }
}
