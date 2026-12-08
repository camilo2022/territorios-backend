<?php

namespace App\Services;

use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Motor de reportes dinámicos (misma idea que los reportes de kanri). Un reporte es configuración (`reports.settings`):
 *
 *  model     clase Eloquent base (sus filtros globales aplican el aislamiento por congregación)
 *  order     [[columna, asc|desc], ...]
 *  fields    grupos de columnas: { grupo: { label, fields: { clave: { label, data_key, type?, default?, ...} } } }
 *            data_key: ruta con puntos (relaciones), p. ej. "territory.number" o "captain.full_name"
 *            type: text (por defecto) | date | datetime | ago (hace X días) | boolean | number | status | week
 *                  | count (relation + where?) | stat (dato del avance: progress, total_blocks, complete_blocks, ...)
 *            default: true = viene marcada al abrir el reporte
 *  filters   { clave: { label, type: select|date_range|boolean|number|months_without, data_key, options?, url?, required? } }
 *            select con `url` (catálogo de la API: /territories/all, /users/options...) o con `options` fijas
 *            months_without: registros sin trabajar hace N meses (data_key: la fecha; nulos cuentan como "nunca")
 *
 * POST /reports/{id}/generate {fields: [claves], filters: {clave: valor}, page, per_page}
 *   → {data: [{Etiqueta: {value, style}}], fields: [etiquetas], keys: [claves], pagination}
 */
class ReportEngine
{
    private const STATUS_STYLES = [
        'Completo' => ['background' => '#DCFCE7', 'color' => '#166534'], 'En curso' => ['background' => '#FEF3C7', 'color' => '#92400E'],
        'Pendiente' => ['background' => '#FEE2E2', 'color' => '#991B1B'], 'Programada' => ['background' => '#DBEAFE', 'color' => '#1E40AF'],
        'Realizada' => ['background' => '#DCFCE7', 'color' => '#166534'], 'Cancelada' => ['background' => '#F1F5F9', 'color' => '#475569'],
        'Sí' => ['background' => '#DCFCE7', 'color' => '#166534'], 'No' => ['background' => '#FEE2E2', 'color' => '#991B1B'],
    ];

    private const STATUS_LABELS = [
        'completed' => 'Completo', 'in_progress' => 'En curso', 'pending' => 'Pendiente',
        'scheduled' => 'Programada', 'cancelled' => 'Cancelada',
    ];

    public function __construct(private TerritoryService $territories)
    {
    }

    /** Todas las columnas del reporte: [clave => definición]. */
    public static function columns(Report $report): array
    {
        $out = [];
        foreach ($report->settings['fields'] ?? [] as $group) {
            foreach ($group['fields'] ?? [] as $key => $field) {
                $out[$key] = $field + ['group' => $group['label'] ?? ''];
            }
        }

        return $out;
    }

    public function generate(Report $report, array $selected, array $filters, ?int $page, int $perPage = 50): array
    {
        $settings = $report->settings;
        $columns = self::columns($report);
        // Las columnas salen en el orden en que el reporte las define (no en el orden en que se marcaron)
        $selected = array_values(array_intersect(array_keys($columns), $selected));
        if (! $selected) {
            $selected = array_keys(array_filter($columns, fn ($c) => $c['default'] ?? false)) ?: array_keys($columns);
        }

        foreach ($settings['filters'] ?? [] as $key => $f) {
            if (($f['required'] ?? false) && blank($filters[$key] ?? null)) {
                throw new \DomainException("Escoge «{$f['label']}» para generar el reporte.");
            }
        }

        /** @var class-string<Model> $model */
        $model = $settings['model'];
        $query = $model::query();
        $this->applyFilters($query, $settings['filters'] ?? [], $filters);

        // Relaciones a cargar (todas las rutas con punto de las columnas escogidas) y conteos
        $with = [];
        foreach ($selected as $key) {
            $c = $columns[$key];
            if (($c['type'] ?? null) === 'count') {
                $rel = $c['relation'];
                $query->withCount([$rel.' as '.$key => fn ($q) => collect($c['where'] ?? [])->each(fn ($v, $col) => $q->where($col, $v))]);
            } elseif (str_contains($c['data_key'] ?? '', '.')) {
                $with[] = substr($c['data_key'], 0, strrpos($c['data_key'], '.'));
            }
        }
        $query->with(array_unique($with));
        foreach ($settings['order'] ?? [['id', 'desc']] as [$col, $dir]) {
            $query->orderBy($col, $dir);
        }

        $rows = $page ? $query->paginate($perPage, ['*'], 'page', $page) : null;
        $items = $rows ? collect($rows->items()) : $query->limit(5000)->get();
        $stats = collect($selected)->contains(fn ($k) => ($columns[$k]['type'] ?? null) === 'stat') ? $this->territories->statsFor($items) : [];

        $data = $items->map(function (Model $m) use ($selected, $columns, $stats) {
            $row = [];
            foreach ($selected as $key) {
                $row[$columns[$key]['label']] = $this->cell($m, $columns[$key], $key, $stats);
            }

            return $row;
        })->values();

        return [
            'data' => $data,
            'fields' => array_map(fn ($k) => $columns[$k]['label'], $selected),
            'keys' => $selected,
            'pagination' => $rows
                ? ['total' => $rows->total(), 'per_page' => $rows->perPage(), 'current_page' => $rows->currentPage(), 'total_pages' => $rows->lastPage()]
                : ['total' => $items->count(), 'per_page' => $items->count(), 'current_page' => 1, 'total_pages' => 1],
        ];
    }

    private function applyFilters(Builder $query, array $defs, array $values): void
    {
        foreach ($defs as $key => $f) {
            $value = $values[$key] ?? null;
            if (blank($value) && $value !== false && $value !== 0) {
                continue;
            }
            $path = $f['data_key'];
            $apply = function (Builder $q, string $column) use ($f, $value) {
                match ($f['type']) {
                    'select' => is_array($value) ? $q->whereIn($column, $value) : $q->where($column, $value),
                    'boolean' => $q->where($column, filter_var($value, FILTER_VALIDATE_BOOLEAN)),
                    'number' => $q->where($column, (float) $value),
                    'date_range' => $q->when($value['from'] ?? null, fn ($w, $from) => $w->where($column, '>=', Carbon::parse($from)->startOfDay()))
                        ->when($value['to'] ?? null, fn ($w, $to) => $w->where($column, '<=', Carbon::parse($to)->endOfDay())),
                    'months_without' => $q->where(fn ($w) => $w->whereNull($column)->orWhere($column, '<', now()->subMonths((int) $value)->toDateString())),
                    default => null,
                };
            };
            if (str_contains($path, '.')) {
                $relation = substr($path, 0, strrpos($path, '.'));
                $column = substr($path, strrpos($path, '.') + 1);
                $query->whereHas($relation, fn ($q) => $apply($q, $column));
            } else {
                $apply($query, $query->getModel()->getTable().'.'.$path);
            }
        }
    }

    private function cell(Model $m, array $c, string $key, array $stats): array
    {
        $type = $c['type'] ?? 'text';
        $raw = match ($type) {
            'count' => $m->getAttribute($key),
            'stat' => $stats[$m->getKey()][$c['data_key']] ?? null,
            default => data_get($m, $c['data_key']),
        };
        $value = match ($type) {
            'date' => $raw ? Carbon::parse($raw)->format('Y-m-d') : 'Nunca',
            'datetime' => $raw ? Carbon::parse($raw)->locale('es')->isoFormat('ddd D MMM YYYY, h:mm a') : '—',
            'week' => $raw ? Carbon::parse($raw)->isoFormat('GGGG-[S]WW') : '—',
            'ago' => $raw ? self::ago(Carbon::parse($raw)) : 'Nunca',
            'boolean' => $raw ? 'Sí' : 'No',
            'status' => self::STATUS_LABELS[$raw] ?? ($raw ?? '—'),
            'stat' => $c['data_key'] === 'progress' ? ($raw ?? 0).' %' : $raw,
            default => $raw ?? '—',
        };
        $style = in_array($type, ['status', 'boolean'], true) ? (self::STATUS_STYLES[$value] ?? null) : null;
        if ($type === 'ago' && $raw) {
            $days = (int) Carbon::parse($raw)->startOfDay()->diffInDays(now()->startOfDay());
            $style = $days <= 60 ? self::STATUS_STYLES['Completo'] : ($days <= 120 ? self::STATUS_STYLES['En curso'] : self::STATUS_STYLES['Pendiente']);
        }

        return ['value' => is_scalar($value) || $value === null ? $value : (string) $value, 'style' => $style];
    }

    public static function ago(Carbon $date): string
    {
        $days = (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);
        if ($days < 0) {
            return 'en '.abs($days).' días';
        }

        return match (true) {
            $days === 0 => 'hoy',
            $days === 1 => 'hace 1 día',
            $days < 60 => "hace $days días",
            default => 'hace '.intdiv($days, 30).' meses',
        };
    }

    /** Lo que la app necesita para pintar el reporte (sin el modelo interno). */
    public static function describe(Report $report): array
    {
        $s = $report->settings;

        return [
            'id' => $report->id, 'slug' => $report->slug, 'name' => $report->name, 'description' => $report->description,
            'icon' => $report->icon, 'permission' => $report->permission,
            'fields' => $s['fields'] ?? [], 'filters' => Arr::map($s['filters'] ?? [], fn ($f) => Arr::except($f, ['data_key'])),
        ];
    }
}
