<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\City;
use App\Models\Congregation;
use App\Models\Department;
use App\Models\MeetingPoint;
use App\Models\Neighborhood;
use App\Models\Outing;
use App\Models\Territory;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\Osm\BlockPolygonizer;
use App\Services\Osm\OsmBlockImporter;
use App\Services\TerritoryBlocks;
use App\Services\TerritoryService;
use App\Support\Geo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Datos de ejemplo con MANZANAS REALES de OpenStreetMap (© OpenStreetMap contributors, ODbL), reproducibles sin internet:
 * los barrios y sus manzanas están en database/seeders/data (neighborhoods.json + <barrio>-blocks.geojson).
 *
 * - Congregación Metrópolis (Cúcuta) con los barrios Virgilio Barco, 6 de Reyes, El Cerrito, San Gerardo, El Tunal,
 *   Metrópolis, García Herreros, Aeropuerto (solo la parte de la Calle 15 con Avenida 2 hasta la Calle 24), Cenabastos
 *   y Puerto Santander.
 * - Congregación Aeropuerto Norte: el resto del barrio Aeropuerto (un barrio repartido por manzanas entre dos congregaciones).
 * - Territorios de 1 a 5 manzanas contiguas (menos manzanas cuanto más grandes son), con registros que dejan
 *   territorios verdes, amarillos y rojos; salidas semanales pasadas y próximas; notificaciones de todo eso.
 */
class DemoSeeder extends Seeder
{
    private const TERRITORIES_PER_NEIGHBORHOOD = 4;

    private const COLORS = ['#1857b6', '#15803d', '#ea580c', '#7c3aed', '#0891b2', '#be185d', '#ca8a04', '#4f46e5'];

    public function run(): void
    {
        if (Congregation::where('name', 'Metrópolis')->exists()) {
            return;
        }
        // Que los datos de ejemplo queden en el historial (botón "Historial" de cada registro)
        config(['audit.console' => true]);
        $nds = Department::where('name', 'Norte de Santander')->pluck('id');
        $cities = City::whereIn('department_id', $nds)->whereIn('name', ['Cúcuta', 'Puerto Santander'])->pluck('id', 'name');
        $notify = app(NotificationService::class);

        // Usuarios: admin (global, sin congregaciones) ya existe; prueba y el equipo de Metrópolis; dos de Aeropuerto Norte
        $metropolis = Congregation::create(['name' => 'Metrópolis', 'city_id' => $cities['Cúcuta']]);
        $norte = Congregation::create(['name' => 'Aeropuerto Norte', 'city_id' => $cities['Cúcuta']]);
        $admin = User::where('username', 'admin')->first();
        $people = [
            ['cammilo.acacio', 'Cammilo Acacio', 'admin', 'P4ssw0rd', $metropolis], ['prueba', 'Usuario de Prueba', 'admin', 'Prueba2026*', null], ['encargado', 'Elena Encargada', 'territory_manager', 'Demo2026*', null],
            ['coordinador', 'Carlos Coordinador', 'outing_coordinator', 'Demo2026*', null], ['capitan', 'Juan Pérez', 'captain', 'Demo2026*', null],
            ['capitan2', 'Ana Pérez', 'captain', 'Demo2026*', null], ['publicador', 'Pedro Publicador', 'publisher', 'Demo2026*', null],
            ['norte', 'Nora Encargada (Norte)', 'territory_manager', 'Demo2026*', $norte], ['capitan_norte', 'Luis Gómez', 'captain', 'Demo2026*', $norte],
        ];
        foreach ($people as [$username, $name, $role, $password, $congregation]) {
            $u = User::firstOrCreate(['username' => $username], ['name' => $name, 'password' => $password, 'active' => true, 'email' => $username === 'cammilo.acacio' ? 'cammilo.acacio@territorios.test' : ($username === 'prueba' ? 'prueba@territorios.test' : null)]);
            $u->syncRoles([$role]);
            if ($congregation) {
                $u->congregations()->syncWithoutDetaching([$congregation->id]);
            }
        }
        $notify->notify('congregation_created', $metropolis->id, 'Administrador creó la congregación Metrópolis (Cúcuta).', $admin, 'congregation', $metropolis->id, [], now()->subDays(130));
        $notify->notify('congregation_created', $norte->id, 'Administrador creó la congregación Aeropuerto Norte (Cúcuta).', $admin, 'congregation', $norte->id, [], now()->subDays(130));

        // Barrios con sus manzanas reales (OSM) y asignación por manzana
        $hoods = json_decode(file_get_contents(database_path('seeders/data/neighborhoods.json')), true);
        $assigned = [];
        foreach ($hoods as $i => $h) {
            $cityId = $cities[$h['city']] ?? $cities['Cúcuta'];
            $geometry = Geo::normalize($h['geometry'] ?? null);
            $hood = Neighborhood::create([
                'city_id' => $cityId, 'name' => $h['name'], 'geometry' => $geometry,
                'center_lat' => $h['center'][0] ?? null, 'center_lng' => $h['center'][1] ?? null,
                'color' => self::COLORS[$i % count(self::COLORS)], 'notes' => $h['notes'] ?? null,
            ]);
            $features = json_decode(file_get_contents(database_path('seeders/data/'.$h['file'])), true)['features'] ?? [];
            // Si el archivo marca partes (Aeropuerto), solo las de `part: metropolis` son de Metrópolis
            $split = collect($features)->contains(fn ($f) => isset($f['properties']['part']));
            $parts = ['metropolis' => [], 'otra' => []];
            foreach ($features as $f) {
                $ring = $f['geometry']['coordinates'][0];
                array_pop($ring);
                [$lng, $lat] = BlockPolygonizer::centroid($ring); // mismo centro que calcula el importador de OSM
                $block = Block::create([
                    'neighborhood_id' => $hood->id, 'code' => $f['properties']['code'], 'source' => 'osm', 'source_ref' => OsmBlockImporter::ref($lat, $lng),
                    'geometry' => $f['geometry'], 'center_lat' => round($lat, 7), 'center_lng' => round($lng, 7),
                    'sort_order' => min(65535, (int) ($f['properties']['order'] ?? 0)),
                ]);
                $parts[! $split || ($f['properties']['part'] ?? null) === 'metropolis' ? 'metropolis' : 'otra'][] = $block->id;
            }
            $isSplit = $split && $parts['otra'];
            // Del resto del barrio, la mitad (en orden de filas) es de Aeropuerto Norte y la otra mitad queda libre
            $parts['otra'] = array_slice($parts['otra'], 0, (int) ceil(count($parts['otra']) / 2));
            Block::whereIn('id', $parts['metropolis'])->update(['congregation_id' => $metropolis->id]);
            $metropolis->neighborhoods()->attach($hood->id, ['partial' => $isSplit]);
            $assigned[] = $h['name'].($isSplit ? ' (parte)' : '');
            if ($isSplit) {
                Block::whereIn('id', $parts['otra'])->update(['congregation_id' => $norte->id]);
                $norte->neighborhoods()->attach($hood->id, ['partial' => true]);
                $notify->neighborhoodsAssigned($norte, [$h['name'].' ('.count($parts['otra']).' manzanas)'], $admin, now()->subDays(129));
            }
        }
        $notify->neighborhoodsAssigned($metropolis, $assigned, $admin, now()->subDays(129));

        // Territorios de 1 a 5 manzanas contiguas
        $next = 1;
        $territories = ['metropolis' => [], 'norte' => []];
        foreach (Neighborhood::orderBy('id')->get() as $i => $hood) {
            foreach ([[$metropolis, 'metropolis', self::TERRITORIES_PER_NEIGHBORHOOD], [$norte, 'norte', 3]] as [$c, $key, $limit]) {
                $blocks = Block::where('neighborhood_id', $hood->id)->where('congregation_id', $c->id)->orderBy('sort_order')->orderBy('id')->get();
                if ($blocks->isEmpty()) {
                    continue;
                }
                $made = 0;
                foreach ($this->clusters($blocks, $limit) as $j => $group) {
                    $number = sprintf('%s-%02d', $key === 'norte' ? 'N' : 'T', $key === 'norte' ? count($territories['norte']) + 1 : $next++);
                    $t = Territory::create([
                        'congregation_id' => $c->id, 'number' => $number, 'name' => $hood->name.' '.($j + 1),
                        'color' => self::COLORS[($i + $j) % count(self::COLORS)],
                    ]);
                    TerritoryBlocks::sync($t, $group->pluck('id')->all());
                    $notify->territoryCreated($t->fresh('neighborhood'), $group->count(), User::where('username', $key === 'norte' ? 'norte' : 'encargado')->first(), now()->subDays(125));
                    $territories[$key][] = $t->fresh();
                    $made++;
                }
            }
        }

        $point = MeetingPoint::create([
            'congregation_id' => $metropolis->id, 'name' => 'Salón del Reino Metrópolis', 'address' => 'Calle 16 # 10-20, Aeropuerto',
            'location' => ['type' => 'Point', 'coordinates' => [-72.50971, 7.93988]], 'latitude' => 7.93988, 'longitude' => -72.50971,
        ]);
        MeetingPoint::create(['congregation_id' => $norte->id, 'name' => 'Salón del Reino Norte', 'address' => 'Avenida 2 # 22-15']);

        $this->history($territories['metropolis'], $territories['norte'], $point);
    }

    /**
     * Agrupa manzanas vecinas en territorios: 5 si son pequeñas, menos cuanto más grandes (1 si pasan de 15 000 m²).
     *
     * @return array<Collection>
     */
    private function clusters(Collection $blocks, int $limit): array
    {
        $areas = $blocks->mapWithKeys(fn ($b) => [$b->id => $this->area($b->geometry)]);
        $verts = $blocks->mapWithKeys(fn ($b) => [$b->id => TerritoryBlocks::vertices($b->geometry)]);
        $free = $blocks->keyBy('id');
        $groups = [];
        while ($free->isNotEmpty() && count($groups) < $limit) {
            $seed = $free->first();
            $a = $areas[$seed->id];
            $size = $a < 2500 ? 5 : ($a < 5000 ? 4 : ($a < 9000 ? 3 : ($a < 15000 ? 2 : 1)));
            $group = collect([$seed]);
            $free->forget($seed->id);
            while ($group->count() < $size) {
                $neighbor = $free->first(fn ($b) => $group->contains(fn ($g) => abs($g->center_lat - $b->center_lat) < 0.002 && abs($g->center_lng - $b->center_lng) < 0.002
                    && TerritoryBlocks::near($verts[$g->id], $verts[$b->id])));
                if (! $neighbor) {
                    break;
                }
                $group->push($neighbor);
                $free->forget($neighbor->id);
            }
            $groups[] = $group;
        }

        return $groups;
    }

    /** Área aproximada en m² del anillo exterior. */
    private function area(array $g): float
    {
        $ring = $g['type'] === 'Polygon' ? $g['coordinates'][0] : $g['coordinates'][0][0];
        $lat0 = deg2rad($ring[0][1]);
        $sum = 0;
        for ($i = 0, $n = count($ring) - 1; $i < $n; $i++) {
            $x1 = $ring[$i][0] * 111320 * cos($lat0); $y1 = $ring[$i][1] * 110574;
            $x2 = $ring[$i + 1][0] * 111320 * cos($lat0); $y2 = $ring[$i + 1][1] * 110574;
            $sum += $x1 * $y2 - $x2 * $y1;
        }

        return abs($sum) / 2;
    }

    /**
     * Historial para que el mapa muestre los tres colores (verde: trabajado hace menos de `stale_days`; amarillo: hace
     * más o a medias; rojo: nunca) y para las notificaciones. Las fechas son relativas a hoy.
     */
    private function history(array $mine, array $theirs, MeetingPoint $point): void
    {
        $service = app(TerritoryService::class);
        $notify = app(NotificationService::class);
        $juan = User::where('username', 'capitan')->first();
        $ana = User::where('username', 'capitan2')->first();
        $coordinator = User::where('username', 'coordinador')->first();
        $ids = fn (Territory $t) => $t->blocks()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $record = fn (Territory $t, int $days, User $who, ?array $partial = null, ?Outing $outing = null) => $service->record(array_filter([
            'outing_id' => $outing?->id, 'territory_id' => $outing ? null : $t->id, 'performed_on' => now()->subDays($days)->toDateString(),
            'completed' => $partial === null, 'participants' => rand(4, 9),
            'blocks' => $partial === null ? null : $partial,
        ], fn ($v) => $v !== null), $who);

        foreach ($mine as $k => $t) {
            $b = $ids($t);
            switch ($k % 5) {
                case 0: // verde: completo hace pocos días (el primero, con salida programada)
                    if ($k === 0) {
                        $past = Outing::create(['scheduled_at' => now()->subDays(9)->setTime(9, 0), 'territory_id' => $t->id, 'meeting_point_id' => $point->id, 'captain_id' => $ana->id, 'created_by' => $coordinator->id]);
                        $notify->outingCreated($past, $coordinator, now()->subDays(12));
                        $record($t, 9, $ana, null, $past);
                    } else {
                        $record($t, 5 + $k % 20, $k % 2 ? $juan : $ana);
                    }
                    break;
                case 1: // amarillo: completo en un ciclo viejo (hace 100+ días)
                    $record($t, 100 + $k, $juan);
                    break;
                case 2: // amarillo: a medias en el ciclo abierto
                    $record($t, 12 + $k % 10, $ana, [['block_id' => $b[0], 'status' => 'complete'], ...(isset($b[1]) ? [['block_id' => $b[1], 'status' => 'partial', 'note' => 'Solo un lado']] : [])]);
                    break;
                case 3: // verde y rojo: ciclo viejo completo y ahora una manzana reciente
                    $record($t, 140, $juan);
                    if (count($b) > 1) {
                        $record($t, 3, $juan, [['block_id' => $b[0], 'status' => 'complete']]);
                    }
                    break;
                default: // rojo: nunca trabajado
                    break;
            }
        }
        foreach ($theirs as $k => $t) {
            if ($k === 0) {
                $record($t, 20, User::where('username', 'capitan_norte')->first());
            }
        }

        // Próximas salidas a territorios rojos (sin trabajar)
        $red = collect($mine)->filter(fn ($t, $k) => $k % 5 === 4)->values();
        foreach ([['Saturday', 9, 0], ['Wednesday', 16, 0]] as $i => [$day, $hour, $min]) {
            if (! isset($red[$i])) {
                continue;
            }
            $outing = Outing::create([
                'scheduled_at' => now()->next($day)->setTime($hour, $min), 'territory_id' => $red[$i]->id, 'meeting_point_id' => $point->id,
                'captain_id' => $i ? $ana->id : $juan->id, 'created_by' => $coordinator->id, 'notes' => $i ? null : 'Empezar por la esquina de la avenida.',
            ]);
            $notify->outingCreated($outing, $coordinator, now()->subDays(1 + $i));
        }
    }
}
