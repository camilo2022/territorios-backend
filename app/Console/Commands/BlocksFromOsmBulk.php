<?php

namespace App\Console\Commands;

use App\Models\Neighborhood;
use App\Services\Osm\OsmBlockImporter;
use Illuminate\Console\Command;

/**
 * Genera las manzanas de muchos barrios seguidos (los importados de OpenStreetMap solo traen un punto): para cada barrio
 * sin manzanas usa su contorno o, si no lo tiene, un cuadro de ~±{radius} grados alrededor de su centro. Es reanudable
 * (guarda lo ya procesado en storage/app/osm-bulk.json) y sigue aunque un barrio falle, porque Overpass se satura.
 */
class BlocksFromOsmBulk extends Command
{
    protected $signature = 'blocks:from-osm-bulk
        {--city= : solo los barrios de esta ciudad (id o nombre)}
        {--limit=0 : máximo de barrios en esta corrida (0 = todos)}
        {--radius=0.005 : medio lado del cuadro en grados (0.005 ≈ 550 m)}
        {--pause=2 : segundos entre consultas a Overpass}
        {--retry : reintenta también los barrios que ya fallaron o salieron sin manzanas}';

    protected $description = 'Genera manzanas desde OpenStreetMap para todos los barrios que no tienen (reanudable)';

    public function handle(OsmBlockImporter $importer): int
    {
        $stateFile = storage_path('app/osm-bulk.json');
        $state = is_file($stateFile) ? (json_decode(file_get_contents($stateFile), true) ?: []) : [];
        $radius = max(0.001, min(0.02, (float) $this->option('radius')));
        $limit = (int) $this->option('limit');

        $query = Neighborhood::withoutGlobalScopes()->whereNull('deleted_at')->whereDoesntHave('blocks')
            ->whereNotNull('center_lat')->orderBy('city_id')->orderBy('id');
        if ($city = $this->option('city')) {
            $query->whereHas('city', fn ($q) => $q->where(is_numeric($city) ? 'id' : 'name', $city));
        }
        $total = (clone $query)->count();
        $done = 0;
        $made = 0;
        $this->info("Barrios sin manzanas: $total");

        foreach ($query->with('city:id,name')->lazyById(200) as $zone) {
            if (! $this->option('retry') && isset($state[$zone->id])) {
                continue;
            }
            if ($limit && $done >= $limit) {
                break;
            }
            $bbox = OsmBlockImporter::bboxOf($zone->geometry) ?? [
                (float) $zone->center_lat - $radius, (float) $zone->center_lng - $radius,
                (float) $zone->center_lat + $radius, (float) $zone->center_lng + $radius,
            ];
            try {
                $r = $importer->import($zone, $zone->geometry ? null : $bbox, null, ['prefix' => 'MZ', 'buildings' => true]);
                $state[$zone->id] = ['ok' => $r['created']];
                $made += $r['created'];
                $this->line("[{$zone->city?->name}] {$zone->name}: {$r['created']} manzanas");
            } catch (\Throwable $e) {
                $state[$zone->id] = ['error' => mb_substr($e->getMessage(), 0, 120)];
                $this->warn("[{$zone->city?->name}] {$zone->name}: ".mb_substr($e->getMessage(), 0, 100));
            }
            $done++;
            if ($done % 10 === 0) {
                file_put_contents($stateFile, json_encode($state));
            }
            sleep((int) $this->option('pause'));
        }
        file_put_contents($stateFile, json_encode($state));
        $this->info("Procesados $done barrios, $made manzanas creadas.");

        return self::SUCCESS;
    }
}
