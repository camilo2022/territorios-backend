<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Territory;
use App\Rules\AssignableBlocks;
use App\Support\Geo;
use Illuminate\Support\Collection;

/**
 * Arma un territorio (tarjeta de predicación) escogiendo manzanas de los barrios asignados a su congregación.
 * Reglas (App\Rules\AssignableBlocks): de 1 a 5 manzanas de la congregación, contiguas y cada una en UN solo territorio.
 */
class TerritoryBlocks
{
    public const MAX_BLOCKS = 5;

    /** Dos manzanas son vecinas si algún vértice de una está a menos de esto (m) de un vértice de la otra (la calle las separa). */
    public const NEIGHBOR_METERS = 60.0;

    public static function sync(Territory $territory, array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        // Las reglas viven en App\Rules\AssignableBlocks (los FormRequest ya las validaron); aquí se revisan otra vez
        // con las filas bloqueadas por si dos personas guardan al mismo tiempo
        $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->whereIn('id', $ids)->lockForUpdate()->get();
        if ($problem = AssignableBlocks::problem($territory->congregation_id, $territory->id, $ids)) {
            throw new \DomainException($problem);
        }

        Block::withoutGlobalScopes()->where('territory_id', $territory->id)->whereNotIn('id', $ids)->update(['territory_id' => null]);
        Block::withoutGlobalScopes()->whereIn('id', $ids)->update(['territory_id' => $territory->id]);

        // Barrio principal: el de la mayoría de sus manzanas
        $territory->neighborhood_id = $blocks->countBy('neighborhood_id')->sortDesc()->keys()->first();
        self::refreshGeometry($territory);
    }

    /** ¿Las manzanas forman un solo grupo de vecinas? Las que no tienen polígono no se revisan. */
    public static function contiguous(Collection $blocks): bool
    {
        $rings = $blocks->filter(fn ($b) => ! empty($b->geometry['coordinates']))->map(fn ($b) => self::vertices($b->geometry))->values();
        if ($rings->count() <= 1) {
            return true;
        }
        $seen = [0 => true];
        $queue = [0];
        while ($queue) {
            $i = array_shift($queue);
            foreach ($rings as $j => $ring) {
                if (! isset($seen[$j]) && self::near($rings[$i], $ring)) {
                    $seen[$j] = true;
                    $queue[] = $j;
                }
            }
        }

        return count($seen) === $rings->count();
    }

    /** Vértices [lat, lng] del anillo exterior (o de todos los polígonos). */
    public static function vertices(array $geometry): array
    {
        $out = [];
        foreach ($geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'] as $poly) {
            foreach ($poly[0] ?? [] as $p) {
                $out[] = [(float) $p[1], (float) $p[0]];
            }
        }

        return $out;
    }

    public static function near(array $a, array $b, float $meters = self::NEIGHBOR_METERS): bool
    {
        foreach ($a as [$lat1, $lng1]) {
            $kx = 111320.0 * cos(deg2rad($lat1));
            foreach ($b as [$lat2, $lng2]) {
                $dx = ($lng2 - $lng1) * $kx;
                $dy = ($lat2 - $lat1) * 110574.0;
                if ($dx * $dx + $dy * $dy <= $meters * $meters) {
                    return true;
                }
            }
        }

        return false;
    }

    /** El contorno del territorio es la unión (MultiPolygon) de los polígonos de sus manzanas. */
    public static function refreshGeometry(Territory $territory): void
    {
        $polygons = [];
        foreach (Block::withoutGlobalScopes()->whereNull('deleted_at')->where('territory_id', $territory->id)->whereNotNull('geometry')->get(['geometry']) as $b) {
            $g = $b->geometry;
            foreach ($g['type'] === 'Polygon' ? [$g['coordinates']] : $g['coordinates'] as $poly) {
                $polygons[] = $poly;
            }
        }
        $geometry = $polygons ? ['type' => 'MultiPolygon', 'coordinates' => $polygons] : null;
        $territory->geometry = $geometry;
        [$territory->center_lat, $territory->center_lng] = Geo::centroid($geometry) ?? [$territory->center_lat, $territory->center_lng];
        $territory->save();
    }
}
