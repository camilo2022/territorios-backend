<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Submodule;
use Illuminate\Database\Seeder;

/**
 * Menú de la app. `url` es la ruta de la pantalla en la app móvil e `icon` un ícono Feather.
 * Cada submódulo está atado a UN permiso: el menú de cada persona solo muestra lo que puede abrir.
 */
class ModulesAndSubmodulesSeeder extends Seeder
{
    public function run(): void
    {
        // Configuración primero; los catálogos geográficos se navegan uno dentro del otro (País → Departamentos →
        // Ciudades → Barrios → Manzanas) y los territorios viven dentro de cada congregación (no son menú propio).
        $menu = [
            ['Configuración', 'settings', [
                ['Módulos', '/modules', 'menu', 'navegation.modules.all'],
                ['Usuarios', '/users', 'users', 'users.all'],
                ['Roles', '/roles', 'shield', 'authorization.roles.all'],
                ['Permisos', '/permissions', 'lock', 'authorization.permissions.all'],
                ['Eventos', '/notification_types', 'bell', 'notification_types.all'],
                ['Importar territorios', '/import', 'upload', 'territories.import'],
                ['Parámetros', '/settings', 'sliders', 'settings.all'],
            ]],
            ['Administración', 'briefcase', [
                ['Mapa general', '/map', 'map', 'territories.map'],
                ['Congregaciones', '/congregations', 'flag', 'congregations.all'],
                ['Salones del reino', '/kingdom_halls', 'home', 'kingdom_halls.all'],
                ['Personas', '/people', 'users', 'people.all'],
                ['País', '/countries', 'globe', 'countries.all'],
            ]],
            ['Catálogos', 'list', [
                ['Rangos', '/ranks', 'award', 'ranks.all'],
                ['Asignaciones', '/assignments', 'clipboard', 'assignments.all'],
                ['Tipos de persona', '/person_types', 'user', 'person_types.all'],
                ['Estado civil', '/marital_statuses', 'heart', 'marital_statuses.all'],
                ['Sexo', '/genders', 'users', 'genders.all'],
                ['Parentescos', '/kinships', 'git-merge', 'kinships.all'],
            ]],
            ['Programación', 'calendar', [
                ['Salidas semanales', '/outings', 'calendar', 'outings.all'],
                ['Mis salidas', '/my_outings', 'user-check', 'outings.mine'],
            ]],
            ['Reportes', 'bar-chart-2', [
                ['Reportes', '/reports', 'bar-chart-2', 'reports.all'],
            ]],
        ];

        // Los niveles internos de País, los grupos (viven en su congregación) y la bandeja de eventos (campana) no son entradas del menú
        Submodule::whereIn('url', ['/departments', '/cities', '/neighborhoods', '/groups', '/notifications', '/document_types', '/meeting_points'])->forceDelete();

        foreach ($menu as $mi => [$name, $icon, $subs]) {
            $module = Module::updateOrCreate(['name' => $name], ['icon' => $icon, 'sort_order' => $mi]);
            foreach ($subs as $si => [$sname, $url, $sicon, $permission]) {
                Submodule::updateOrCreate(['url' => $url], [
                    'name' => $sname, 'icon' => $sicon, 'sort_order' => $si, 'module_id' => $module->id,
                    'permission_id' => Permission::where('name', $permission)->value('id'),
                ]);
            }
        }
    }
}
