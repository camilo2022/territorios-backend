<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Neighborhood;
use App\Models\Territory;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * Importa un FeatureCollection (por ejemplo, dibujado en geojson.io o exportado de Google My Maps) a UN barrio.
 *
 * Cada Feature es un polígono y su tipo se indica en `properties.kind`:
 *  - "neighborhood": contorno del barrio (reemplaza el actual)
 *  - "territory": number, name, color?   (territorio de la congregación a la que está asignado el barrio)
 *  - "block": code, territory? (número; si falta, la manzana queda libre), order?, notes?
 * Si falta `kind` pero hay `code`, se toma como manzana; si hay `number`, como territorio. Reimportar actualiza lo existente.
 * Un territorio no puede pasar de TerritoryBlocks::MAX_BLOCKS manzanas.
 */
class GeoImportService
{
    public function import(array $collection, Neighborhood $hood): array
    {
        $features = $collection['features'] ?? [];
        $summary = ['territories' => 0, 'neighborhoods' => 0, 'blocks' => 0, 'skipped' => 0, 'errors' => []];
        $congregationId = $hood->congregations()->value('congregations.id');

        $parsed = ['territory' => [], 'neighborhood' => [], 'block' => []];
        foreach ($features as $i => $f) {
            $p = $f['properties'] ?? [];
            $kind = $this->kind($p);
            $geometry = Geo::normalize($f);
            $error = $kind ? Geo::validate($geometry, ['Polygon', 'MultiPolygon']) : 'no se pudo saber qué es (agrega properties.kind).';
            if ($error) {
                $summary['skipped']++;
                $summary['errors'][] = 'Elemento '.($i + 1).': '.$error;
                continue;
            }
            $parsed[$kind][] = [$i + 1, $p, $geometry];
        }

        DB::transaction(function () use (&$summary, $parsed, $hood, $congregationId) {
            foreach ($parsed['neighborhood'] as [$n, $p, $g]) {
                $hood->geometry = $g;
                [$hood->center_lat, $hood->center_lng] = Geo::centroid($g);
                $hood->save();
                $summary['neighborhoods']++;
            }

            foreach ($parsed['territory'] as [$n, $p, $g]) {
                if (! $congregationId) {
                    $summary['skipped']++; $summary['errors'][] = "Elemento $n: el barrio no está asignado a ninguna congregación (asígnalo antes de importar territorios)."; continue;
                }
                if (blank($p['number'] ?? null)) {
                    $summary['skipped']++; $summary['errors'][] = "Elemento $n: el territorio necesita properties.number."; continue;
                }
                $t = Territory::withoutGlobalScopes()->firstOrNew(['congregation_id' => $congregationId, 'number' => (string) $p['number']]);
                $t->neighborhood_id ??= $hood->id;
                $t->name = $p['name'] ?? $t->name ?? 'Territorio '.$p['number'];
                $t->color = $p['color'] ?? $t->color ?? '#1857b6';
                [$t->center_lat, $t->center_lng] = Geo::centroid($g);
                $t->save();
                $summary['territories']++;
            }

            $touched = [];
            foreach ($parsed['block'] as [$n, $p, $g]) {
                if (blank($p['code'] ?? null)) {
                    $summary['skipped']++; $summary['errors'][] = "Elemento $n: la manzana necesita properties.code."; continue;
                }
                $t = null;
                if (! blank($p['territory'] ?? null)) {
                    $t = $congregationId ? Territory::withoutGlobalScopes()->where('congregation_id', $congregationId)->where('number', (string) $p['territory'])->first() : null;
                    if (! $t) {
                        $summary['skipped']++; $summary['errors'][] = "Elemento $n: no existe el territorio '{$p['territory']}' (impórtalo primero o corrige properties.territory)."; continue;
                    }
                }
                [$lat, $lng] = Geo::centroid($g);
                $block = Block::withoutGlobalScopes()->firstOrNew(['neighborhood_id' => $hood->id, 'code' => (string) $p['code']]);
                if ($block->territory_id && $t && $block->territory_id !== $t->id) {
                    $summary['skipped']++; $summary['errors'][] = "Elemento $n: la manzana {$p['code']} ya pertenece a otro territorio."; continue;
                }
                if ($t && $block->territory_id !== $t->id && Block::withoutGlobalScopes()->where('territory_id', $t->id)->count() >= TerritoryBlocks::MAX_BLOCKS) {
                    $summary['skipped']++; $summary['errors'][] = "Elemento $n: el territorio {$t->number} ya tiene ".TerritoryBlocks::MAX_BLOCKS.' manzanas.'; continue;
                }
                $block->fill([
                    'territory_id' => $t?->id ?? $block->territory_id,
                    'geometry' => $g, 'center_lat' => $lat, 'center_lng' => $lng, 'sort_order' => (int) ($p['order'] ?? 0), 'notes' => $p['notes'] ?? null,
                    'source' => $block->exists ? $block->source : 'import',
                ])->save();
                if ($block->territory_id) {
                    $touched[$block->territory_id] = true;
                }
                $summary['blocks']++;
            }

            foreach (Territory::withoutGlobalScopes()->whereIn('id', array_keys($touched))->get() as $t) {
                TerritoryBlocks::refreshGeometry($t);
            }

            // Barrio sin contorno: su centro es el promedio de sus manzanas
            if (! $hood->center_lat) {
                $b = Block::withoutGlobalScopes()->where('neighborhood_id', $hood->id)->whereNotNull('center_lat');
                if ($b->exists()) {
                    $hood->update(['center_lat' => round($b->avg('center_lat'), 7), 'center_lng' => round($b->avg('center_lng'), 7)]);
                }
            }
        });

        return $summary;
    }

    private function kind(array $p): ?string
    {
        $k = strtolower((string) ($p['kind'] ?? $p['tipo'] ?? ''));
        $k = ['territorio' => 'territory', 'barrio' => 'neighborhood', 'manzana' => 'block'][$k] ?? $k;
        if (in_array($k, ['territory', 'neighborhood', 'block'], true)) {
            return $k;
        }

        return isset($p['code']) ? 'block' : (isset($p['number']) ? 'territory' : null);
    }
}
