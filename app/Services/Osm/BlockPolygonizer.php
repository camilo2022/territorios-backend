<?php

namespace App\Services\Osm;

/**
 * Manzanas reales a partir de la red de calles de OpenStreetMap, en PHP puro (sin GEOS ni librerías).
 * Las calles se convierten en un grafo plano; cada cara cerrada es una manzana, que se filtra (área, anchura) y se encoge
 * unos metros para que la calle se vea entre manzanas.
 *
 *   $blocks = (new BlockPolygonizer)->build($overpass['elements'], [
 *       'bbox' => [S, W, N, E],          // área pedida; solo quedan las manzanas cuyo centro cae dentro
 *       'zone' => $zone->geometry,       // opcional: GeoJSON Polygon/MultiPolygon; el centro debe caer dentro
 *       'inset' => 5.0, 'include_service' => false,
 *   ]);
 *   // => ['blocks' => [['geometry' => GeoJSON Polygon [lng,lat], 'center' => [lat,lng], 'area_m2' => int, 'order' => int, 'neighbors' => [int...]], ...],
 *   //     'stats' => [...], 'rejected' => [['reason' => 'small|big|thin', 'geometry' => ...], ...]]
 */
class BlockPolygonizer
{
    public const STREETS = ['motorway', 'trunk', 'primary', 'secondary', 'tertiary', 'unclassified', 'residential', 'living_street', 'pedestrian', 'road',
        'motorway_link', 'trunk_link', 'primary_link', 'secondary_link', 'tertiary_link'];

    public float $minArea = 400.0;    // m² antes de encoger: isletas, glorietas, triángulos de giro
    public float $maxArea = 60000.0;  // m²: parque/aeropuerto/zona sin calles mapeadas
    public float $minWidth = 12.0;    // m: separadores de doble calzada (2·área/perímetro)
    public float $simplify = 1.5;     // m, Douglas-Peucker
    public float $grid = 60.0;        // m, celda para buscar cruces sin nodo
    public float $rowBand = 45.0;     // m, separación para considerar otra fila al ordenar

    private float $lat0 = 0.0;
    private float $lon0 = 0.0;
    private float $kx = 1.0;
    private const KY = 110574.0;

    public function build(array $elements, array $o = []): array
    {
        $t0 = microtime(true);
        $bbox = $o['bbox'] ?? null;
        $inset = (float) ($o['inset'] ?? 5.0);
        $margin = (float) ($o['margin'] ?? 0.0015);
        $big = $bbox ? [$bbox[0] - $margin, $bbox[1] - $margin, $bbox[2] + $margin, $bbox[3] + $margin] : null;

        $ll = $this->loadSegments($elements, (bool) ($o['include_service'] ?? false), $big);
        if (! $ll) {
            return ['blocks' => [], 'rejected' => [], 'stats' => ['segments' => 0, 'blocks' => 0]];
        }
        $segs = [];
        foreach ($ll as [$a, $b]) {
            $segs[] = [$this->toXY($a[0], $a[1]), $this->toXY($b[0], $b[1])];
        }
        [$segs, $crossings] = $this->nodeCrossings($segs);
        [$adj, $pt] = $this->prune($segs);
        $raw = $this->faces($adj, $pt);
        $stats = ['segments' => count($segs), 'crossings_noded' => $crossings, 'faces' => count($raw), 'too_small' => 0, 'too_big' => 0, 'too_thin' => 0, 'outside' => 0, 'inset_failed' => 0];

        $zoneRings = [];
        if (! empty($o['zone']['coordinates'])) {
            $polys = $o['zone']['type'] === 'Polygon' ? [$o['zone']['coordinates']] : $o['zone']['coordinates'];
            foreach ($polys as $poly) {
                $zoneRings[] = array_map(fn ($p) => $this->toXY($p[1], $p[0]), $poly[0]); // solo el anillo exterior
            }
        }
        $theta = $this->dominantAngle($adj, $pt);
        $cos = cos(-$theta); $sin = sin(-$theta);

        $blocks = []; $rejected = [];
        foreach ($raw as $ring) {
            $a = self::area($ring);
            $c = self::centroid($ring);
            [$clon, $clat] = $this->toLL($c[0], $c[1]);
            if ($bbox && ! ($bbox[0] <= $clat && $clat <= $bbox[2] && $bbox[1] <= $clon && $clon <= $bbox[3])) {
                $stats['outside']++; continue;
            }
            if ($zoneRings) {
                $in = false;
                foreach ($zoneRings as $zr) {
                    if (self::pointInRing($c, $zr)) { $in = true; break; }
                }
                if (! $in) { $stats['outside']++; continue; }
            }
            if ($a < $this->minArea) { $stats['too_small']++; $rejected[] = ['reason' => 'small', 'geometry' => $this->polygon($ring)]; continue; }
            if ($a > $this->maxArea) { $stats['too_big']++; $rejected[] = ['reason' => 'big', 'geometry' => $this->polygon($ring)]; continue; }
            if (self::width($ring) < $this->minWidth) { $stats['too_thin']++; $rejected[] = ['reason' => 'thin', 'geometry' => $this->polygon($ring)]; continue; }

            $simple = $this->simplifyRing($ring, $this->simplify);
            $shrunk = null;
            if ($inset > 0) {
                foreach ([$inset, $inset * 0.6, $inset * 0.3] as $d) {
                    if ($shrunk = $this->insetRing($simple, $d)) {
                        break;
                    }
                }
                if (! $shrunk) {
                    $stats['inset_failed']++;
                }
            }
            $shrunk = $shrunk ?: $simple;
            $cc = self::centroid($shrunk);
            $blocks[] = ['ring' => $shrunk, 'street' => $ring, 'area' => (int) round(self::area($shrunk)), 'c' => $cc,
                'u' => $cc[0] * $cos - $cc[1] * $sin, 'v' => $cc[0] * $sin + $cc[1] * $cos];
        }

        // Filas de norte a sur en el eje de las calles; dentro de la fila, de oeste a este
        usort($blocks, fn ($p, $q) => $q['v'] <=> $p['v']);
        $rows = [];
        foreach ($blocks as $b) {
            $last = count($rows) - 1;
            if ($last >= 0 && abs($rows[$last][0]['v'] - $b['v']) < $this->rowBand) {
                $rows[$last][] = $b;
            } else {
                $rows[] = [$b];
            }
        }
        $ordered = [];
        foreach ($rows as $row) {
            usort($row, fn ($p, $q) => $p['u'] <=> $q['u']);
            array_push($ordered, ...$row);
        }

        // Vecindad: dos manzanas son vecinas si comparten un tramo de calle
        $owner = [];
        foreach ($ordered as $i => $b) {
            $r = $b['street']; $n = count($r);
            for ($k = 0; $k < $n; $k++) {
                $p = self::key($r[$k]); $q = self::key($r[($k + 1) % $n]);
                $owner[$p < $q ? "$p|$q" : "$q|$p"][] = $i;
            }
        }
        $nb = array_fill(0, count($ordered), []);
        foreach ($owner as $own) {
            if (count($own) === 2 && $own[0] !== $own[1]) {
                $nb[$own[0]][$own[1]] = true; $nb[$own[1]][$own[0]] = true;
            }
        }

        $out = [];
        foreach ($ordered as $i => $b) {
            [$lon, $lat] = $this->toLL($b['c'][0], $b['c'][1]);
            $out[] = ['geometry' => $this->polygon($b['ring']), 'center' => [$lat, $lon], 'area_m2' => $b['area'], 'order' => $i + 1, 'neighbors' => array_keys($nb[$i])];
        }
        $stats['blocks'] = count($out);
        $stats['ms'] = (int) round((microtime(true) - $t0) * 1000);

        return ['blocks' => $out, 'rejected' => $rejected, 'stats' => $stats];
    }

    /** ¿El punto [lat, lng] cae dentro de la geometría GeoJSON (Polygon/MultiPolygon, anillo exterior)? Para la idempotencia. */
    public static function contains(?array $geometry, float $lat, float $lng): bool
    {
        if (empty($geometry['coordinates'])) {
            return false;
        }
        foreach ($geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'] as $poly) {
            if (self::pointInRing([$lng, $lat], $poly[0])) {
                return true;
            }
        }

        return false;
    }

    // ---------------------------------------------------------------- pasos

    private function loadSegments(array $elements, bool $service, ?array $bbox): array
    {
        $kinds = array_flip($service ? [...self::STREETS, 'service'] : self::STREETS);
        $segs = []; $minLat = 90; $maxLat = -90; $minLon = 180; $maxLon = -180;
        foreach ($elements as $e) {
            $t = $e['tags'] ?? [];
            if (($e['type'] ?? '') !== 'way' || ! isset($kinds[$t['highway'] ?? '']) || ($t['area'] ?? '') === 'yes' || empty($e['geometry'])) {
                continue;
            }
            $g = array_map(fn ($p) => [round($p['lat'], 7), round($p['lon'], 7)], $e['geometry']);
            for ($i = 0, $n = count($g) - 1; $i < $n; $i++) {
                $a = $g[$i]; $b = $g[$i + 1];
                if ($a == $b) {
                    continue;
                }
                if ($bbox && ! (self::inBbox($a, $bbox) || self::inBbox($b, $bbox))) {
                    continue;
                }
                $ka = sprintf('%.7F,%.7F', $a[0], $a[1]); $kb = sprintf('%.7F,%.7F', $b[0], $b[1]);
                $segs[$ka < $kb ? "$ka|$kb" : "$kb|$ka"] = [$a, $b];
                $minLat = min($minLat, $a[0], $b[0]); $maxLat = max($maxLat, $a[0], $b[0]);
                $minLon = min($minLon, $a[1], $b[1]); $maxLon = max($maxLon, $a[1], $b[1]);
            }
        }
        if (! $segs) {
            return [];
        }
        $this->lat0 = ($minLat + $maxLat) / 2; $this->lon0 = ($minLon + $maxLon) / 2;
        $this->kx = 111320.0 * cos(deg2rad($this->lat0));

        return array_values($segs);
    }

    private static function inBbox(array $p, array $b): bool
    {
        return $b[0] <= $p[0] && $p[0] <= $b[2] && $b[1] <= $p[1] && $p[1] <= $b[3];
    }

    private function toXY(float $lat, float $lon): array
    {
        return [round(($lon - $this->lon0) * $this->kx, 3), round(($lat - $this->lat0) * self::KY, 3)];
    }

    /** [lng, lat] */
    private function toLL(float $x, float $y): array
    {
        return [round($this->lon0 + $x / $this->kx, 7), round($this->lat0 + $y / self::KY, 7)];
    }

    private function polygon(array $ring): array
    {
        $r = array_map(fn ($p) => $this->toLL($p[0], $p[1]), $ring);
        $r[] = $r[0];

        return ['type' => 'Polygon', 'coordinates' => [$r]];
    }

    private static function key(array $p): string
    {
        return sprintf('%.3F,%.3F', $p[0], $p[1]);
    }

    /** Parte los segmentos que se cruzan en su interior sin compartir nodo. */
    private function nodeCrossings(array $segs): array
    {
        $grid = [];
        foreach ($segs as $i => [$a, $b]) {
            $x0 = (int) floor(min($a[0], $b[0]) / $this->grid); $x1 = (int) floor(max($a[0], $b[0]) / $this->grid);
            $y0 = (int) floor(min($a[1], $b[1]) / $this->grid); $y1 = (int) floor(max($a[1], $b[1]) / $this->grid);
            for ($cx = $x0; $cx <= $x1; $cx++) {
                for ($cy = $y0; $cy <= $y1; $cy++) {
                    $grid["$cx,$cy"][] = $i;
                }
            }
        }
        $cuts = []; $seen = []; $n = 0;
        foreach ($grid as $ids) {
            $m = count($ids);
            for ($ii = 0; $ii < $m; $ii++) {
                for ($jj = $ii + 1; $jj < $m; $jj++) {
                    $i = $ids[$ii]; $j = $ids[$jj];
                    if (isset($seen["$i,$j"])) {
                        continue;
                    }
                    $seen["$i,$j"] = true;
                    [$a, $b] = $segs[$i]; [$c, $d] = $segs[$j];
                    if ($a == $c || $a == $d || $b == $c || $b == $d) {
                        continue;
                    }
                    $rx = $b[0] - $a[0]; $ry = $b[1] - $a[1]; $sx = $d[0] - $c[0]; $sy = $d[1] - $c[1];
                    $den = $rx * $sy - $ry * $sx;
                    if (abs($den) < 1e-9) {
                        continue;
                    }
                    $t = (($c[0] - $a[0]) * $sy - ($c[1] - $a[1]) * $sx) / $den;
                    $u = (($c[0] - $a[0]) * $ry - ($c[1] - $a[1]) * $rx) / $den;
                    if ($t > 1e-6 && $t < 1 - 1e-6 && $u > 1e-6 && $u < 1 - 1e-6) {
                        $p = [round($a[0] + $t * $rx, 3), round($a[1] + $t * $ry, 3)];
                        $cuts[$i][] = [$t, $p]; $cuts[$j][] = [$u, $p]; $n++;
                    }
                }
            }
        }
        $out = [];
        foreach ($segs as $i => [$a, $b]) {
            $pts = [$a];
            if (isset($cuts[$i])) {
                usort($cuts[$i], fn ($p, $q) => $p[0] <=> $q[0]);
                foreach ($cuts[$i] as [, $p]) {
                    $pts[] = $p;
                }
            }
            $pts[] = $b;
            for ($k = 0, $m = count($pts) - 1; $k < $m; $k++) {
                $p = self::key($pts[$k]); $q = self::key($pts[$k + 1]);
                if ($p !== $q) {
                    $out[$p < $q ? "$p|$q" : "$q|$p"] = [$pts[$k], $pts[$k + 1]];
                }
            }
        }

        return [array_values($out), $n];
    }

    /** Grafo [clave => [clave vecina => true]] sin puntas sueltas, y las coordenadas de cada clave. */
    private function prune(array $segs): array
    {
        $adj = []; $pt = [];
        foreach ($segs as [$a, $b]) {
            $ka = self::key($a); $kb = self::key($b);
            $pt[$ka] = $a; $pt[$kb] = $b;
            $adj[$ka][$kb] = true; $adj[$kb][$ka] = true;
        }
        $stack = [];
        foreach ($adj as $n => $v) {
            if (count($v) === 1) {
                $stack[] = $n;
            }
        }
        while ($stack) {
            $n = array_pop($stack);
            if (! isset($adj[$n]) || count($adj[$n]) !== 1) {
                continue;
            }
            $m = array_key_first($adj[$n]);
            unset($adj[$n], $adj[$m][$n]);
            if (count($adj[$m]) === 1) {
                $stack[] = $m;
            } elseif (! $adj[$m]) {
                unset($adj[$m]);
            }
        }

        return [$adj, $pt];
    }

    /**
     * Caras acotadas del grafo plano. En cada nodo los vecinos se ordenan por ángulo; el siguiente de u→v es el vecino de v
     * inmediatamente anterior (horario) a u: las caras interiores salen antihorarias (área > 0) y la exterior, negativa.
     */
    private function faces(array $adj, array $pt): array
    {
        $order = []; $pos = [];
        foreach ($adj as $n => $v) {
            $keys = array_map('strval', array_keys($v));
            $p = $pt[$n];
            usort($keys, fn ($x, $y) => atan2($pt[$x][1] - $p[1], $pt[$x][0] - $p[0]) <=> atan2($pt[$y][1] - $p[1], $pt[$y][0] - $p[0]));
            $order[$n] = $keys;
            foreach ($keys as $i => $m) {
                $pos["$n>$m"] = $i;
            }
        }
        $visited = []; $out = [];
        foreach ($order as $u => $list) {
            $u = (string) $u;
            foreach ($list as $v) {
                if (isset($visited["$u>$v"])) {
                    continue;
                }
                $ring = []; $a = $u; $b = $v;
                while (! isset($visited["$a>$b"])) {
                    $visited["$a>$b"] = true;
                    $ring[] = $pt[$a];
                    $nb = $order[$b];
                    $next = $nb[($pos["$b>$a"] - 1 + count($nb)) % count($nb)];
                    $a = $b; $b = $next;
                }
                if (count($ring) >= 3 && self::area($ring) > 0) {
                    $out[] = $ring;
                }
            }
        }

        return $out;
    }

    private function dominantAngle(array $adj, array $pt): float
    {
        $sx = 0.0; $sy = 0.0;
        foreach ($adj as $a => $nb) {
            foreach ($nb as $b => $_) {
                if (strcmp((string) $a, (string) $b) < 0) {
                    $p = $pt[$a]; $q = $pt[$b];
                    // mismo sentido que en Python (a < b por coordenadas): con ·4 el sentido del segmento no cambia el resultado
                    $L = hypot($q[0] - $p[0], $q[1] - $p[1]); $t = atan2($q[1] - $p[1], $q[0] - $p[0]) * 4;
                    $sx += $L * cos($t); $sy += $L * sin($t);
                }
            }
        }

        return atan2($sy, $sx) / 4;
    }

    // ---------------------------------------------------------------- geometría

    public static function area(array $r): float
    {
        $s = 0.0; $n = count($r);
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $s += $r[$i][0] * $r[$j][1] - $r[$j][0] * $r[$i][1];
        }

        return $s / 2;
    }

    private static function perimeter(array $r): float
    {
        $s = 0.0; $n = count($r);
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $s += hypot($r[$j][0] - $r[$i][0], $r[$j][1] - $r[$i][1]);
        }

        return $s;
    }

    private static function width(array $r): float
    {
        $p = self::perimeter($r);

        return $p ? 2 * self::area($r) / $p : 0.0;
    }

    public static function centroid(array $r): array
    {
        $a = self::area($r); $cx = 0.0; $cy = 0.0; $n = count($r);
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $f = $r[$i][0] * $r[$j][1] - $r[$j][0] * $r[$i][1];
            $cx += ($r[$i][0] + $r[$j][0]) * $f; $cy += ($r[$i][1] + $r[$j][1]) * $f;
        }

        return [$cx / (6 * $a), $cy / (6 * $a)];
    }

    private function dp(array $pts, float $tol): array
    {
        $n = count($pts);
        if ($n < 3) {
            return $pts;
        }
        $a = $pts[0]; $b = $pts[$n - 1];
        $dx = $b[0] - $a[0]; $dy = $b[1] - $a[1]; $L = hypot($dx, $dy);
        $dmax = 0.0; $idx = 0;
        for ($i = 1; $i < $n - 1; $i++) {
            $p = $pts[$i];
            $d = $L ? abs($dx * ($a[1] - $p[1]) - $dy * ($a[0] - $p[0])) / $L : hypot($p[0] - $a[0], $p[1] - $a[1]);
            if ($d > $dmax) {
                $dmax = $d; $idx = $i;
            }
        }
        if ($dmax <= $tol) {
            return [$a, $b];
        }
        $left = $this->dp(array_slice($pts, 0, $idx + 1), $tol);
        array_pop($left);

        return array_merge($left, $this->dp(array_slice($pts, $idx), $tol));
    }

    private function simplifyRing(array $r, float $tol): array
    {
        if (count($r) <= 4) {
            return $r;
        }
        $far = function (array $r) {
            $best = 0; $bd = -1.0;
            foreach ($r as $i => $p) {
                $d = hypot($p[0] - $r[0][0], $p[1] - $r[0][1]);
                if ($d > $bd) {
                    $bd = $d; $best = $i;
                }
            }

            return $best;
        };
        $i0 = $far($r);
        $r = array_merge(array_slice($r, $i0), array_slice($r, 0, $i0));
        $i1 = $far($r);
        $h1 = $this->dp(array_slice($r, 0, $i1 + 1), $tol); array_pop($h1);
        $h2 = $this->dp(array_merge(array_slice($r, $i1), [$r[0]]), $tol); array_pop($h2);
        $out = array_merge($h1, $h2);

        return count($out) >= 3 ? $out : $r;
    }

    private static function isSimple(array $r): bool
    {
        $n = count($r);
        $ccw = fn ($a, $b, $c) => ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($b[1] - $a[1]) * ($c[0] - $a[0]);
        for ($i = 0; $i < $n; $i++) {
            $a = $r[$i]; $b = $r[($i + 1) % $n];
            for ($j = $i + 2; $j < $n; $j++) {
                if ($i === 0 && $j === $n - 1) {
                    continue;
                }
                $c = $r[$j]; $d = $r[($j + 1) % $n];
                if ($ccw($a, $b, $c) * $ccw($a, $b, $d) < 0 && $ccw($c, $d, $a) * $ccw($c, $d, $b) < 0) {
                    return false;
                }
            }
        }

        return true;
    }

    /** Encoge un anillo antihorario `d` metros (inglete limitado a 3·d). null si se degenera. */
    private function insetRing(array $r, float $d): ?array
    {
        $n = count($r); $out = [];
        for ($i = 0; $i < $n; $i++) {
            $p0 = $r[($i - 1 + $n) % $n]; $p1 = $r[$i]; $p2 = $r[($i + 1) % $n];
            $e1 = [$p1[0] - $p0[0], $p1[1] - $p0[1]]; $e2 = [$p2[0] - $p1[0], $p2[1] - $p1[1]];
            $l1 = hypot($e1[0], $e1[1]); $l2 = hypot($e2[0], $e2[1]);
            if (! $l1 || ! $l2) {
                continue;
            }
            $n1 = [-$e1[1] / $l1, $e1[0] / $l1]; $n2 = [-$e2[1] / $l2, $e2[0] / $l2];
            $bx = $n1[0] + $n2[0]; $by = $n1[1] + $n2[1]; $bl = hypot($bx, $by);
            if ($bl < 1e-6) {
                continue;
            }
            $bx /= $bl; $by /= $bl;
            $k = $d / max($bx * $n1[0] + $by * $n1[1], 1 / 3);
            $out[] = [$p1[0] + $bx * $k, $p1[1] + $by * $k];
        }
        if (count($out) < 3) {
            return null;
        }
        $a = self::area($out);

        return ($a <= 0 || $a >= self::area($r) || ! self::isSimple($out)) ? null : $out;
    }

    public static function pointInRing(array $p, array $r): bool
    {
        [$x, $y] = $p; $in = false; $n = count($r);
        for ($i = 0; $i < $n; $i++) {
            [$x0, $y0] = $r[$i]; [$x1, $y1] = $r[($i + 1) % $n];
            if (($y0 > $y) !== ($y1 > $y) && $x < ($x1 - $x0) * ($y - $y0) / ($y1 - $y0) + $x0) {
                $in = ! $in;
            }
        }

        return $in;
    }
}
