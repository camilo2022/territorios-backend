<?php

namespace App\Services\Osm;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Descarga las calles (ways highway=*) de un área desde la API pública Overpass de OpenStreetMap.
 *
 * - Prueba varios servidores en orden; un servidor que responde 200 con HTML o con un error en `remark` se descarta.
 * - El área se amplía con un margen y se redondea hacia fuera a múltiplos de 0,005° para que pedidos parecidos usen la misma caché.
 * - Caché en archivo (storage/app/osm) por `cache_days` días y una sola petición a la vez (Cache::lock).
 */
class OverpassClient
{
    public const MARGIN = 0.0015; // grados; calles alrededor para cerrar las manzanas del borde
    private const STEP = 0.005;

    /** @param array $bbox [S, W, N, E] @return array elementos `way` con `tags` y `geometry` */
    public function highways(array $bbox): array
    {
        [$s, $w, $n, $e] = array_map('floatval', $bbox);
        if ($s >= $n || $w >= $e) {
            throw new \DomainException('El área pedida no es válida.');
        }
        if (self::km2($bbox) > (float) config('services.overpass.max_km2', 25)) {
            throw new \DomainException('Área demasiado grande; acércate o divide el territorio.');
        }

        $q = [
            floor(($s - self::MARGIN) / self::STEP) * self::STEP, floor(($w - self::MARGIN) / self::STEP) * self::STEP,
            ceil(($n + self::MARGIN) / self::STEP) * self::STEP, ceil(($e + self::MARGIN) / self::STEP) * self::STEP,
        ];
        $box = implode(',', array_map(fn ($v) => sprintf('%.3F', $v), $q));
        $file = $this->cachePath().'/hw_'.sha1($box).'.json';
        if ($cached = $this->fromCache($file)) {
            return $cached;
        }

        try {
            return Cache::lock('overpass', 90)->block(60, function () use ($box, $file) {
                if ($cached = $this->fromCache($file)) { // otra petición la trajo mientras esperábamos
                    return $cached;
                }
                $elements = $this->fetch($box);
                if (! is_dir(dirname($file))) {
                    mkdir(dirname($file), 0775, true);
                }
                file_put_contents($file, json_encode(['bbox' => $box, 'elements' => $elements]));

                return $elements;
            });
        } catch (LockTimeoutException) {
            throw new \DomainException('OpenStreetMap está atendiendo otra búsqueda, intenta en unos segundos.');
        }
    }

    /**
     * Centros de los edificios (ways building=*) del área, para saber si una cuadra tiene casas. Misma caché y servidores.
     *
     * @return array<array{0: float, 1: float}> [lat, lng]
     */
    public function buildings(array $bbox): array
    {
        [$s, $w, $n, $e] = array_map('floatval', $bbox);
        $box = implode(',', array_map(fn ($v) => sprintf('%.3F', $v), [floor(($s - self::MARGIN) / self::STEP) * self::STEP, floor(($w - self::MARGIN) / self::STEP) * self::STEP, ceil(($n + self::MARGIN) / self::STEP) * self::STEP, ceil(($e + self::MARGIN) / self::STEP) * self::STEP]));
        $file = $this->cachePath().'/bl_'.sha1($box).'.json';
        if ($cached = $this->fromCache($file)) {
            return $cached;
        }
        try {
            return Cache::lock('overpass', 90)->block(60, function () use ($box, $file) {
                if ($cached = $this->fromCache($file)) {
                    return $cached;
                }
                $elements = $this->fetch($box, 'way["building"](%s);out center qt;');
                $points = [];
                foreach ($elements as $el) {
                    if (isset($el['center']['lat'], $el['center']['lon'])) {
                        $points[] = [round($el['center']['lat'], 6), round($el['center']['lon'], 6)];
                    }
                }
                if (! is_dir(dirname($file))) {
                    mkdir(dirname($file), 0775, true);
                }
                file_put_contents($file, json_encode(['bbox' => $box, 'elements' => $points]));

                return $points;
            });
        } catch (LockTimeoutException) {
            throw new \DomainException('OpenStreetMap está atendiendo otra búsqueda, intenta en unos segundos.');
        }
    }

    /** Área aproximada del bbox en km². */
    public static function km2(array $bbox): float
    {
        [$s, $w, $n, $e] = array_map('floatval', $bbox);

        return abs($n - $s) * 110.574 * abs($e - $w) * 111.320 * cos(deg2rad(($s + $n) / 2));
    }

    private function fetch(string $box, string $body = 'way["highway"](%s);out tags geom qt;'): array
    {
        $query = '[out:json][timeout:25][maxsize:33554432];'.sprintf($body, $box);
        $timeout = (int) config('services.overpass.timeout', 25);
        $started = microtime(true);
        foreach ((array) config('services.overpass.endpoints', []) as $url) {
            // La app espera 90 s: no se empieza otro servidor si ya no alcanzaría a responder
            $left = 80 - (microtime(true) - $started);
            if ($left < 10) {
                break;
            }
            try {
                $res = Http::asForm()->withUserAgent((string) config('services.overpass.user_agent', 'territorios-app/1.0'))
                    ->timeout((int) min($timeout + 3, $left))->connectTimeout(8)
                    ->post($url, ['data' => $query]);
                $json = $res->successful() ? json_decode($res->body(), true) : null;
                $remark = is_array($json) ? (string) ($json['remark'] ?? '') : '';
                if (is_array($json) && is_array($json['elements'] ?? null) && ! preg_match('/error|timed out|out of memory/i', $remark)) {
                    return $json['elements'];
                }
                Log::warning('Overpass sin datos válidos', ['url' => $url, 'status' => $res->status(), 'remark' => $remark ?: mb_substr($res->body(), 0, 200)]);
            } catch (\Throwable $e) {
                Log::warning('Overpass no respondió', ['url' => $url, 'error' => $e->getMessage()]);
            }
        }

        throw new \DomainException('OpenStreetMap no respondió, intenta en unos minutos.');
    }

    private function fromCache(string $file): ?array
    {
        $days = (int) config('services.overpass.cache_days', 7);
        if ($days <= 0 || ! is_file($file) || filemtime($file) < time() - $days * 86400) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data['elements'] ?? null) ? $data['elements'] : null;
    }

    private function cachePath(): string
    {
        return (string) config('services.overpass.cache_path', storage_path('app/osm'));
    }
}
