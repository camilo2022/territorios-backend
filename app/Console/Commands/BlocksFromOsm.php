<?php

namespace App\Console\Commands;

use App\Models\Neighborhood;
use App\Services\Osm\OsmBlockImporter;
use Illuminate\Console\Command;

/** Crea las manzanas reales de un barrio a partir de las calles de OpenStreetMap. */
class BlocksFromOsm extends Command
{
    protected $signature = 'blocks:from-osm
        {neighborhood : id o nombre exacto del barrio}
        {--bbox= : área S,W,N,E (por defecto, el contorno del barrio)}
        {--inset=5 : metros que se encoge cada manzana para dejar ver la calle (0 a 10)}
        {--service : las calles de servicio (highway=service) también dividen manzanas}
        {--prefix=MZ : prefijo de los códigos nuevos}
        {--dry-run : solo mostrar lo que se crearía}
        {--export= : guardar las manzanas encontradas en un archivo GeoJSON}';

    protected $description = 'Genera las manzanas de un barrio desde OpenStreetMap (© OpenStreetMap contributors, ODbL)';

    public function handle(OsmBlockImporter $importer): int
    {
        $arg = $this->argument('neighborhood');
        $zone = Neighborhood::withoutGlobalScopes()->whereNull('deleted_at')->where(is_numeric($arg) ? 'id' : 'name', $arg)->first();
        if (! $zone) {
            $this->error("No existe el barrio '$arg'.");

            return self::FAILURE;
        }
        $bbox = null;
        if ($this->option('bbox')) {
            $bbox = array_map('floatval', explode(',', $this->option('bbox')));
            if (count($bbox) !== 4) {
                $this->error('--bbox debe ser S,W,N,E');

                return self::FAILURE;
            }
        }
        $opts = ['inset' => max(0, min(10, (float) $this->option('inset'))), 'include_service' => (bool) $this->option('service'), 'prefix' => $this->option('prefix')];

        try {
            $preview = $importer->preview($zone, $bbox, $opts);
            $s = $preview['stats'];
            $this->info("{$zone->name}: {$s['blocks']} manzanas encontradas ({$s['new']} nuevas, {$s['existing']} ya existían).");
            $this->line('Descartadas: '.($s['too_small'] ?? 0).' pequeñas, '.($s['too_big'] ?? 0).' muy grandes, '.($s['too_thin'] ?? 0).' angostas.');

            if ($file = $this->option('export')) {
                file_put_contents($file, json_encode($preview['blocks'] + ['attribution' => OsmBlockImporter::ATTRIBUTION]));
                $this->line("Exportado a $file");
            }
            if ($this->option('dry-run')) {
                return self::SUCCESS;
            }
            $r = $importer->import($zone, $bbox, null, $opts);
            $this->info("Creadas {$r['created']} manzanas, omitidas {$r['skipped']}. ".OsmBlockImporter::ATTRIBUTION);

            return self::SUCCESS;
        } catch (\DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
