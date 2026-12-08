<?php

namespace App\Services\Osm;

use App\Models\Block;
use App\Models\Neighborhood;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * Genera manzanas reales de un barrio a partir de las calles de OpenStreetMap.
 *
 * Es idempotente: una manzana se omite si ya existe su `source_ref` (en cualquier barrio, aunque se haya borrado, para que no
 * resucite), si su centro cae dentro de una manzana existente o si el centro de una existente cae dentro de ella.
 * Nunca modifica las manzanas que ya están.
 */
class OsmBlockImporter
{
    public const ATTRIBUTION = '© OpenStreetMap contributors';

    public function __construct(private OverpassClient $client, private BlockPolygonizer $polygonizer)
    {
    }

    /** Lo que se crearía, sin guardar nada. */
    public function preview(Neighborhood $zone, ?array $bbox, array $opts = []): array
    {
        $r = $this->compute($zone, $bbox, $opts);
        $feature = fn ($b) => Geo::feature($b['geometry'], [
            'ref' => $b['ref'], 'area_m2' => $b['area_m2'], 'exists' => $b['exists'], 'center' => $b['center'], 'order' => $b['order'],
            'buildings' => $b['buildings'] ?? null, 'neighborhood' => $zone->name,
        ]);

        return [
            'blocks' => ['type' => 'FeatureCollection', 'features' => array_map($feature, $r['blocks'])],
            'rejected' => ['type' => 'FeatureCollection', 'features' => array_map(fn ($x) => Geo::feature($x['geometry'], ['reason' => $x['reason']]), $r['rejected'])],
            'stats' => $r['stats'],
            'bbox' => $r['bbox'],
            'attribution' => self::ATTRIBUTION,
        ];
    }

    /** Crea las manzanas nuevas (todas o solo las de `$refs`). */
    public function import(Neighborhood $zone, ?array $bbox, ?array $refs = null, array $opts = []): array
    {
        $r = $this->compute($zone, $bbox, $opts);
        $wanted = $refs !== null ? array_flip(array_map('strval', $refs)) : null;
        $new = array_values(array_filter($r['blocks'], fn ($b) => ! $b['exists'] && ($wanted === null || isset($wanted[$b['ref']]))));
        $skipped = count(array_filter($r['blocks'], fn ($b) => $b['exists'] && ($wanted === null || isset($wanted[$b['ref']]))));
        $prefix = strtoupper(trim((string) ($opts['prefix'] ?? 'MZ'))) ?: 'MZ';

        $created = DB::transaction(function () use ($zone, $new, $prefix) {
            $next = $this->lastNumber($zone, $prefix);
            $created = 0;
            foreach ($new as $b) {
                Block::create([
                    'neighborhood_id' => $zone->id, 'territory_id' => null,
                    'code' => sprintf('%s-%03d', $prefix, ++$next), 'source' => 'osm', 'source_ref' => $b['ref'],
                    'geometry' => $b['geometry'], 'center_lat' => round($b['center'][0], 7), 'center_lng' => round($b['center'][1], 7),
                    'sort_order' => min(65535, $b['order']), 'buildings_count' => $b['buildings'] ?? null,
                ]);
                $created++;
            }

            return $created;
        });

        return ['created' => $created, 'skipped' => $skipped, 'stats' => $r['stats'] + ['bbox' => $r['bbox']]];
    }

    private function compute(Neighborhood $zone, ?array $bbox, array $opts): array
    {
        $useZone = false;
        if (! $bbox) {
            $bbox = self::bboxOf($zone->geometry);
            $useZone = (bool) $bbox;
        }
        if (! $bbox) {
            throw new \DomainException('El barrio no tiene contorno: indica el área a buscar.');
        }
        $bbox = array_map('floatval', array_values($bbox));

        $elements = $this->client->highways($bbox);
        $result = $this->polygonizer->build($elements, [
            'bbox' => $bbox, 'zone' => $useZone ? $zone->geometry : null,
            'inset' => (float) ($opts['inset'] ?? 5.0), 'include_service' => (bool) ($opts['include_service'] ?? false),
            'margin' => OverpassClient::MARGIN,
        ]);

        // Manzanas existentes cerca del área (las borradas solo cuentan por su source_ref)
        $pad = 0.003;
        $existing = Block::withoutGlobalScopes()->whereNull('deleted_at')->whereNotNull('geometry')
            ->whereBetween('center_lat', [$bbox[0] - $pad, $bbox[2] + $pad])->whereBetween('center_lng', [$bbox[1] - $pad, $bbox[3] + $pad])
            ->get(['id', 'geometry', 'center_lat', 'center_lng']);
        $refs = array_flip(Block::withoutGlobalScopes()->whereNotNull('source_ref')->whereBetween('center_lat', [$bbox[0] - $pad, $bbox[2] + $pad])->whereBetween('center_lng', [$bbox[1] - $pad, $bbox[3] + $pad])->pluck('source_ref')->all());

        $blocks = [];
        foreach ($result['blocks'] as $b) {
            $b['ref'] = self::ref($b['center'][0], $b['center'][1]);
            $b['exists'] = isset($refs[$b['ref']]) || $existing->contains(fn ($e) => BlockPolygonizer::contains($e->geometry, $b['center'][0], $b['center'][1])
                || ($e->center_lat !== null && BlockPolygonizer::contains($b['geometry'], (float) $e->center_lat, (float) $e->center_lng)));
            $blocks[] = $b;
        }
        if (! empty($opts['buildings'])) { // cuántos edificios de OSM hay dentro de cada cuadra (0 = lote vacío, cancha, etc.)
            $points = $this->client->buildings($bbox);
            foreach ($blocks as &$b) {
                $b['buildings'] = $this->countInside($b['geometry'], $points);
            }
            unset($b);
        }
        $stats = $result['stats'] + ['new' => count(array_filter($blocks, fn ($b) => ! $b['exists'])), 'existing' => count(array_filter($blocks, fn ($b) => $b['exists']))];

        return ['blocks' => $blocks, 'rejected' => $result['rejected'], 'stats' => $stats, 'bbox' => $bbox];
    }

    /** Edificios (puntos [lat, lng]) dentro de la cuadra. */
    private function countInside(array $geometry, array $points): int
    {
        $bb = self::bboxOf($geometry);
        if (! $bb) {
            return 0;
        }
        $n = 0;
        foreach ($points as [$lat, $lng]) {
            if ($lat >= $bb[0] && $lat <= $bb[2] && $lng >= $bb[1] && $lng <= $bb[3] && BlockPolygonizer::contains($geometry, $lat, $lng)) {
                $n++;
            }
        }

        return $n;
    }

    public static function ref(float $lat, float $lng): string
    {
        return sprintf('%.5F,%.5F', $lat, $lng);
    }

    /** [S, W, N, E] de un Polygon/MultiPolygon, o null. */
    public static function bboxOf(?array $geometry): ?array
    {
        if (empty($geometry['coordinates']) || ! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
            return null;
        }
        $lats = []; $lngs = [];
        foreach ($geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'] as $poly) {
            foreach ($poly[0] ?? [] as $p) {
                $lngs[] = (float) $p[0]; $lats[] = (float) $p[1];
            }
        }

        return $lats ? [min($lats), min($lngs), max($lats), max($lngs)] : null;
    }

    /** Mayor sufijo numérico de los códigos `{prefix}-NNN` del barrio, contando las borradas. */
    private function lastNumber(Neighborhood $zone, string $prefix): int
    {
        $max = 0;
        $codes = Block::withoutGlobalScopes()->where('neighborhood_id', $zone->id)->where('code', 'like', $prefix.'-%')->pluck('code');
        foreach ($codes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $max;
    }
}
