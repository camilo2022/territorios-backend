<?php

namespace Database\Seeders;

use App\Models\Report;
use Illuminate\Database\Seeder;

/**
 * Reportes dinámicos iniciales. Para crear otro reporte basta agregar una entrada aquí (o una fila en `reports`) con su
 * modelo, columnas y filtros (formato en App\Services\ReportEngine) y crear su permiso reports.view.<slug>: aparece solo
 * en la app para quien tenga ese permiso.
 */
class ReportsSeeder extends Seeder
{
    public function run(): void
    {
        $territory = ['label' => 'Territorio', 'type' => 'select', 'url' => '/territories/all', 'params' => ['per_page' => 500, 'column' => 'number', 'dir' => 'asc'], 'option' => ['number', 'name']];
        $congregation = ['label' => 'Congregación', 'type' => 'select', 'url' => '/congregations/all', 'params' => ['per_page' => 200, 'column' => 'name', 'dir' => 'asc'], 'option' => ['name']];
        $captain = ['label' => 'Capitán', 'type' => 'select', 'url' => '/people/options', 'option' => ['full_name']];

        $reports = [
            [
                'slug' => 'territory_history', 'name' => 'Historial de un territorio', 'icon' => 'clock',
                'description' => 'Cada vez que se trabajó un territorio: fecha, hace cuánto, capitán y manzanas completas o parciales.',
                'settings' => [
                    'model' => \App\Models\PreachingRecord::class,
                    'order' => [['performed_on', 'desc'], ['id', 'desc']],
                    'fields' => [
                        'record' => ['label' => 'Registro', 'fields' => [
                            'performed_on' => ['label' => 'Fecha', 'data_key' => 'performed_on', 'type' => 'date', 'default' => true],
                            'ago' => ['label' => 'Hace cuánto', 'data_key' => 'performed_on', 'type' => 'ago', 'default' => true],
                            'completed' => ['label' => 'Territorio completo', 'data_key' => 'completed', 'type' => 'boolean', 'default' => true],
                            'complete_blocks' => ['label' => 'Manzanas completas', 'type' => 'count', 'relation' => 'blocks', 'where' => ['status' => 'complete'], 'default' => true],
                            'partial_blocks' => ['label' => 'Manzanas parciales', 'type' => 'count', 'relation' => 'blocks', 'where' => ['status' => 'partial'], 'default' => true],
                            'participants' => ['label' => 'Participantes', 'data_key' => 'participants', 'type' => 'number'],
                            'duration' => ['label' => 'Duración (min)', 'data_key' => 'duration_minutes', 'type' => 'number'],
                            'observations' => ['label' => 'Observaciones', 'data_key' => 'observations'],
                        ]],
                        'territory' => ['label' => 'Territorio', 'fields' => [
                            'territory_number' => ['label' => 'Número', 'data_key' => 'territory.number', 'default' => true],
                            'territory_name' => ['label' => 'Nombre', 'data_key' => 'territory.name'],
                            'neighborhood' => ['label' => 'Barrio', 'data_key' => 'territory.neighborhood.name'],
                        ]],
                        'people' => ['label' => 'Salida', 'fields' => [
                            'captain' => ['label' => 'Capitán', 'data_key' => 'captain.full_name', 'default' => true],
                            'outing' => ['label' => 'Salida programada', 'data_key' => 'outing.scheduled_at', 'type' => 'datetime'],
                        ]],
                    ],
                    'filters' => [
                        'territory_id' => $territory + ['data_key' => 'territory_id', 'required' => true],
                        'performed_on' => ['label' => 'Fecha', 'type' => 'date_range', 'data_key' => 'performed_on'],
                        'captain_id' => $captain + ['data_key' => 'captain_id'],
                        'completed' => ['label' => 'Solo completos', 'type' => 'boolean', 'data_key' => 'completed'],
                    ],
                ],
            ],
            [
                'slug' => 'territory_progress', 'name' => 'Avance por territorio', 'icon' => 'trending-up',
                'description' => 'Avance del ciclo abierto, manzanas por estado y último ciclo completo de cada territorio.',
                'settings' => [
                    'model' => \App\Models\Territory::class,
                    'order' => [['number', 'asc']],
                    'fields' => [
                        'territory' => ['label' => 'Territorio', 'fields' => [
                            'number' => ['label' => 'Número', 'data_key' => 'number', 'default' => true],
                            'name' => ['label' => 'Nombre', 'data_key' => 'name', 'default' => true],
                            'neighborhood' => ['label' => 'Barrio', 'data_key' => 'neighborhood.name', 'default' => true],
                            'congregation' => ['label' => 'Congregación', 'data_key' => 'congregation.name'],
                            'status' => ['label' => 'Estado', 'data_key' => 'status', 'type' => 'status', 'default' => true],
                        ]],
                        'progress' => ['label' => 'Avance', 'fields' => [
                            'progress' => ['label' => 'Avance', 'data_key' => 'progress', 'type' => 'stat', 'default' => true],
                            'total_blocks' => ['label' => 'Manzanas', 'data_key' => 'total_blocks', 'type' => 'stat', 'default' => true],
                            'complete_blocks' => ['label' => 'Completas', 'data_key' => 'complete_blocks', 'type' => 'stat'],
                            'partial_blocks' => ['label' => 'Parciales', 'data_key' => 'partial_blocks', 'type' => 'stat'],
                            'pending_blocks' => ['label' => 'Pendientes', 'data_key' => 'pending_blocks', 'type' => 'stat'],
                            'last_worked_at' => ['label' => 'Última vez', 'data_key' => 'last_worked_at', 'type' => 'date', 'default' => true],
                            'ago' => ['label' => 'Hace cuánto', 'data_key' => 'last_worked_at', 'type' => 'ago'],
                            'last_completed_at' => ['label' => 'Último ciclo completo', 'data_key' => 'last_completed_at', 'type' => 'date'],
                        ]],
                    ],
                    'filters' => [
                        'congregation_id' => $congregation + ['data_key' => 'congregation_id'],
                        'status' => ['label' => 'Estado', 'type' => 'select', 'data_key' => 'status', 'options' => [['value' => 'pending', 'label' => 'Pendiente'], ['value' => 'in_progress', 'label' => 'En curso'], ['value' => 'completed', 'label' => 'Completo']]],
                    ],
                ],
            ],
            [
                'slug' => 'unworked', 'name' => 'Territorios sin trabajar', 'icon' => 'alert-circle',
                'description' => 'Territorios que llevan varios meses sin trabajarse (o nunca se han trabajado).',
                'settings' => [
                    'model' => \App\Models\Territory::class,
                    'order' => [['last_worked_at', 'asc'], ['number', 'asc']],
                    'fields' => [
                        'territory' => ['label' => 'Territorio', 'fields' => [
                            'number' => ['label' => 'Número', 'data_key' => 'number', 'default' => true],
                            'name' => ['label' => 'Nombre', 'data_key' => 'name', 'default' => true],
                            'neighborhood' => ['label' => 'Barrio', 'data_key' => 'neighborhood.name', 'default' => true],
                            'last_worked_at' => ['label' => 'Última vez', 'data_key' => 'last_worked_at', 'type' => 'date', 'default' => true],
                            'ago' => ['label' => 'Hace cuánto', 'data_key' => 'last_worked_at', 'type' => 'ago', 'default' => true],
                            'congregation' => ['label' => 'Congregación', 'data_key' => 'congregation.name'],
                        ]],
                    ],
                    'filters' => [
                        'months' => ['label' => 'Meses sin trabajar', 'type' => 'months_without', 'data_key' => 'last_worked_at', 'default' => 2],
                        'congregation_id' => $congregation + ['data_key' => 'congregation_id'],
                    ],
                ],
            ],
            [
                'slug' => 'outings', 'name' => 'Salidas por congregación y semana', 'icon' => 'calendar',
                'description' => 'Salidas semanales con su semana, territorio, capitán y si ya se registró lo trabajado.',
                'settings' => [
                    'model' => \App\Models\Outing::class,
                    'order' => [['scheduled_at', 'desc']],
                    'fields' => [
                        'outing' => ['label' => 'Salida', 'fields' => [
                            'week' => ['label' => 'Semana', 'data_key' => 'scheduled_at', 'type' => 'week', 'default' => true],
                            'scheduled_at' => ['label' => 'Día y hora', 'data_key' => 'scheduled_at', 'type' => 'datetime', 'default' => true],
                            'status' => ['label' => 'Estado', 'data_key' => 'status', 'type' => 'status', 'default' => true],
                            'meeting_point' => ['label' => 'Punto de encuentro (casa del anfitrión)', 'data_key' => 'host.address'],
                            'captain' => ['label' => 'Capitán', 'data_key' => 'captain.full_name', 'default' => true],
                        ]],
                        'territory' => ['label' => 'Territorio', 'fields' => [
                            'territory' => ['label' => 'Territorio', 'data_key' => 'territory.number', 'default' => true],
                            'congregation' => ['label' => 'Congregación', 'data_key' => 'territory.congregation.name', 'default' => true],
                            'recorded' => ['label' => 'Registro completo', 'data_key' => 'record.completed', 'type' => 'boolean'],
                        ]],
                    ],
                    'filters' => [
                        'congregation_id' => $congregation + ['data_key' => 'territory.congregation_id'],
                        'scheduled_at' => ['label' => 'Fecha', 'type' => 'date_range', 'data_key' => 'scheduled_at'],
                        'captain_id' => $captain + ['data_key' => 'captain_id'],
                    ],
                ],
            ],
        ];

        foreach ($reports as $i => $r) {
            Report::updateOrCreate(['slug' => $r['slug']], $r + ['permission' => 'reports.view.'.$r['slug'], 'sort_order' => $i]);
        }
    }
}
