<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\ReportAllRequest;
use App\Http\Requests\Report\ReportFindRequest;
use App\Http\Requests\Report\ReportGenerateRequest;
use App\Http\Requests\Report\ReportTerritoryPdfRequest;
use App\Models\Report;
use App\Services\PermissionService;
use App\Services\ReportEngine;
use App\Models\Territory;
use App\Services\TerritoryService;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Barryvdh\DomPDF\Facade\Pdf;

/** Reportes dinámicos (definidos en la tabla `reports`, ver ReportEngine) y tarjeta de territorio en PDF. */
class ReportController extends Controller
{
    use ApiMessage, ApiResponser;

    public function __construct(private TerritoryService $service)
    {
    }

    /** Reportes que el usuario puede generar (cada uno con su permiso). */
    public function all(ReportAllRequest $request)
    {
        try {
            $names = app(PermissionService::class)->names($request->user());
            $reports = Report::orderBy('sort_order')->orderBy('name')
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'LIKE', '%'.$request->input('search').'%'))
                ->get()->filter(fn (Report $r) => in_array($r->permission, $names, true))
                ->map(fn (Report $r) => ['id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'description' => $r->description, 'icon' => $r->icon])->values();

            return $this->successResponse(
                $reports,
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function find(ReportFindRequest $request, $id)
    {
        try {
            $report = Report::findOrFail($id);
            if (! in_array($report->permission, app(PermissionService::class)->names($request->user()), true)) {
                return $this->errorResponse(['message' => 'No tienes permiso para este reporte.'], 403);
            }

            return $this->successResponse(
                ReportEngine::describe($report),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** POST /reports/{id}/generate {fields: [claves], filters: {clave: valor}, page?, per_page?}. */
    public function generate(ReportGenerateRequest $request, ReportEngine $engine, $id)
    {
        try {
            $report = Report::findOrFail($id);
            if (! in_array($report->permission, app(PermissionService::class)->names($request->user()), true)) {
                return $this->errorResponse(['message' => 'No tienes permiso para este reporte.'], 403);
            }
            $data = $request->validated();

            return $this->successResponse(
                $engine->generate($report, $data['fields'] ?? [], $data['filters'] ?? [], $data['page'] ?? 1, $data['per_page'] ?? 50),
                $this->getMessage('Success'),
                200
            );
        } catch (\DomainException $e) {
            return $this->errorResponse(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Tarjeta de territorio en PDF: mapa de manzanas coloreado por estado + lista de manzanas. */
    public function territoryPdf(ReportTerritoryPdfRequest $request, $id)
    {
        try {
            $territory = Territory::with('neighborhood:id,name')->findOrFail($id);
            $blocks = $this->service->blocksWithStatus($territory);
            $stats = $this->service->statsFor(collect([$territory]))[$territory->id];

            $pdf = Pdf::loadView('reports.territory-card', [
                'territory' => $territory, 'blocks' => $blocks, 'stats' => $stats,
                'svg' => $this->svg($blocks),
            ])->setPaper('letter');

            return $pdf->download("territorio-{$territory->number}.pdf");
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Dibuja las manzanas en un SVG (proyección simple con corrección por latitud). */
    private function svg($blocks): string
    {
        $polys = [];
        foreach ($blocks as $b) {
            if (! $b->geometry) {
                continue;
            }
            $rings = $b->geometry['type'] === 'Polygon' ? [$b->geometry['coordinates'][0]] : array_map(fn ($p) => $p[0], $b->geometry['coordinates']);
            $polys[] = [$b, $rings];
        }
        if (! $polys) {
            return '';
        }
        $all = collect($polys)->flatMap(fn ($p) => collect($p[1])->flatten(1));
        $minLng = $all->min(0); $maxLng = $all->max(0); $minLat = $all->min(1); $maxLat = $all->max(1);
        $k = cos(deg2rad(($minLat + $maxLat) / 2));
        $w = max(($maxLng - $minLng) * $k, 1e-9); $h = max($maxLat - $minLat, 1e-9);
        $W = 680; $H = 460; $scale = min($W / $w, $H / $h);
        $px = fn ($lng) => round(10 + ($lng - $minLng) * $k * $scale, 1);
        $py = fn ($lat) => round(10 + ($maxLat - $lat) * $scale, 1);
        $fill = ['recent' => '#86efac', 'stale' => '#fde68a', 'pending' => '#fca5a5'];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.($W + 20).'" height="'.(int) ($h * $scale + 20).'">';
        foreach ($polys as [$b, $rings]) {
            foreach ($rings as $ring) {
                $points = collect($ring)->map(fn ($p) => $px($p[0]).','.$py($p[1]))->implode(' ');
                $svg .= '<polygon points="'.$points.'" fill="'.$fill[$b->map_status].'" stroke="#334155" stroke-width="1"/>';
            }
            if ($b->center_lat) {
                $svg .= '<text x="'.$px($b->center_lng).'" y="'.$py($b->center_lat).'" font-size="9" text-anchor="middle" fill="#0f172a">'.e($b->code).'</text>';
            }
        }

        return $svg.'</svg>';
    }
}
