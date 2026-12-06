<?php

namespace App\Support;

/**
 * Utilidades GeoJSON (RFC 7946). Las coordenadas son [longitud, latitud]; la app móvil las invierte para react-native-maps.
 */
class Geo
{
    public const TYPES = ['Point', 'Polygon', 'MultiPolygon'];

    /** Acepta Geometry, Feature o FeatureCollection de un solo elemento y devuelve solo la Geometry (o null). */
    public static function normalize(mixed $input): ?array
    {
        if (is_string($input)) {
            $input = json_decode($input, true);
        }
        if (! is_array($input) || empty($input['type'])) {
            return null;
        }
        if ($input['type'] === 'Feature') {
            return self::normalize($input['geometry'] ?? null);
        }
        if ($input['type'] === 'FeatureCollection') {
            return count($input['features'] ?? []) === 1 ? self::normalize($input['features'][0]) : null;
        }

        return ['type' => $input['type'], 'coordinates' => $input['coordinates'] ?? null];
    }

    /** Devuelve el mensaje de error de una geometría, o null si es válida. */
    public static function validate(?array $g, array $types = self::TYPES): ?string
    {
        if (! $g) {
            return 'no es un GeoJSON válido (Geometry o Feature).';
        }
        if (! in_array($g['type'], $types, true)) {
            return 'debe ser de tipo '.implode(' o ', $types).'.';
        }
        $c = $g['coordinates'];
        if (! is_array($c)) {
            return 'no tiene coordenadas.';
        }
        if ($g['type'] === 'Point') {
            return self::validPosition($c) ? null : 'el punto debe ser [longitud, latitud].';
        }
        $polygons = $g['type'] === 'Polygon' ? [$c] : $c;
        foreach ($polygons as $rings) {
            if (! is_array($rings) || ! count($rings)) {
                return 'el polígono no tiene anillos.';
            }
            foreach ($rings as $ring) {
                if (! is_array($ring) || count($ring) < 4) {
                    return 'cada anillo necesita al menos 4 posiciones (el último repite el primero).';
                }
                foreach ($ring as $pos) {
                    if (! self::validPosition($pos)) {
                        return 'hay una posición inválida (usa [longitud, latitud] dentro de rango).';
                    }
                }
                if ($ring[0][0] != $ring[count($ring) - 1][0] || $ring[0][1] != $ring[count($ring) - 1][1]) {
                    return 'el anillo no está cerrado (la última posición debe repetir la primera).';
                }
            }
        }

        return null;
    }

    private static function validPosition(mixed $p): bool
    {
        return is_array($p) && count($p) >= 2 && is_numeric($p[0]) && is_numeric($p[1])
            && abs($p[0]) <= 180 && abs($p[1]) <= 90;
    }

    /** Centro [lat, lng] (promedio del anillo exterior, sin repetir el punto de cierre). */
    public static function centroid(?array $g): ?array
    {
        if (! $g || empty($g['coordinates'])) {
            return null;
        }
        if ($g['type'] === 'Point') {
            return [(float) $g['coordinates'][1], (float) $g['coordinates'][0]];
        }
        $ring = $g['type'] === 'Polygon' ? $g['coordinates'][0] : $g['coordinates'][0][0];
        array_pop($ring);
        if (! count($ring)) {
            return null;
        }
        $lng = array_sum(array_column($ring, 0)) / count($ring);
        $lat = array_sum(array_column($ring, 1)) / count($ring);

        return [round($lat, 7), round($lng, 7)];
    }

    /** Lee un bbox "S,W,N,E" (o arreglo) y lo devuelve como [S, W, N, E] en float; null si no viene. DomainException si es inválido. */
    public static function bbox(mixed $value): ?array
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }
        $parts = is_array($value) ? array_values($value) : explode(',', (string) $value);
        if (count($parts) !== 4 || count(array_filter($parts, 'is_numeric')) !== 4) {
            throw new \DomainException('El área debe tener el formato sur,oeste,norte,este.');
        }
        [$s, $w, $n, $e] = array_map('floatval', $parts);
        if ($s >= $n || $w >= $e || abs($s) > 90 || abs($n) > 90 || abs($w) > 180 || abs($e) > 180) {
            throw new \DomainException('El área indicada no es válida.');
        }

        return [$s, $w, $n, $e];
    }

    public static function feature(?array $geometry, array $properties = []): ?array
    {
        return $geometry ? ['type' => 'Feature', 'geometry' => $geometry, 'properties' => $properties] : null;
    }
}
