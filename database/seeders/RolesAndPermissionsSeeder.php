<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/** Permisos con el patrón recurso.accion y los 5 roles de la propuesta. Se puede volver a correr sin duplicar. */
class RolesAndPermissionsSeeder extends Seeder
{
    /** Recurso => [título del recurso, acciones estándar]. */
    private const CRUD = [
        'congregations' => ['congregaciones', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'users' => ['usuarios', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'authorization.roles' => ['roles', ['all', 'find', 'store', 'update', 'audit']],
        'authorization.permissions' => ['permisos', ['all', 'find', 'store', 'update', 'audit']],
        'navegation.modules' => ['módulos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'navegation.submodules' => ['submódulos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'countries' => ['países', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'departments' => ['departamentos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'cities' => ['ciudades', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'territories' => ['territorios', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'neighborhoods' => ['barrios', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'blocks' => ['manzanas', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'outings' => ['salidas', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'records' => ['registros de predicación', ['all', 'find', 'store', 'audit']],
        'people' => ['personas', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'groups' => ['grupos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'kingdom_halls' => ['salones del reino', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'ranks' => ['rangos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'assignments' => ['asignaciones', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'person_types' => ['tipos de persona', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'document_types' => ['tipos de documento', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'marital_statuses' => ['estados civiles', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'genders' => ['sexos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'kinships' => ['parentescos', ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']],
        'notification_types' => ['tipos de notificación', ['all', 'find', 'update']],
    ];

    private const ACTION = [
        'all' => 'Listar', 'find' => 'Consultar', 'store' => 'Crear', 'update' => 'Actualizar',
        'delete' => 'Eliminar', 'restore' => 'Restaurar', 'audit' => 'Ver historial de cambios de',
    ];

    private const EXTRA = [
        'territories.map' => ['Ver mapa general', 'Permite ver todos los territorios en el mapa con su estado.'],
        'territories.history' => ['Ver historial de territorios', 'Permite ver los registros y ciclos de un territorio.'],
        'territories.import' => ['Importar territorios (GeoJSON)', 'Permite importar manzanas y territorios de un barrio desde un archivo GeoJSON.'],
        'people.manage_group' => ['Gestionar personas de mi grupo', 'Permite a capitanes y subcapitanes editar los datos de las personas de su grupo.'],
        'outings.mine' => ['Ver mis salidas', 'Permite ver las salidas donde la persona es capitán o auxiliar.'],
        'outings.assign_captain' => ['Asignar capitán', 'Permite escoger o cambiar el capitán y el auxiliar de una salida.'],
        'outings.record' => ['Registrar predicación', 'Permite registrar lo trabajado en una salida.'],
        'reports.all' => ['Ver reportes', 'Permite abrir el módulo de reportes dinámicos.'],
        'reports.view.territory_history' => ['Reporte: historial de un territorio', 'Cada salida o registro de un territorio con su fecha, capitán y manzanas.'],
        'reports.view.territory_progress' => ['Reporte: avance por territorio', 'Avance del ciclo y último ciclo completo de cada territorio.'],
        'reports.view.unworked' => ['Reporte: territorios sin trabajar', 'Territorios que llevan meses sin trabajarse.'],
        'reports.view.outings' => ['Reporte: salidas por congregación y semana', 'Salidas programadas y realizadas por semana y capitán.'],
        'reports.pdf' => ['Tarjeta de territorio en PDF', 'Permite descargar la tarjeta imprimible de un territorio.'],
        'notifications.all' => ['Ver notificaciones', 'Permite ver los eventos (territorios trabajados, salidas, asignaciones).'],
        'settings.all' => ['Ver parámetros generales', 'Permite consultar los parámetros del sistema.'],
        'settings.update' => ['Actualizar parámetros generales', 'Permite cambiar los parámetros del sistema.'],
        'audits.all' => ['Ver auditoría general', 'Permite ver el historial de cambios de todo el sistema.'],
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $all = [];
        foreach (self::CRUD as $resource => [$title, $actions]) {
            foreach ($actions as $a) {
                $all["$resource.$a"] = [self::ACTION[$a].' '.$title, "Permite ".mb_strtolower(self::ACTION[$a])." $title."];
            }
        }
        foreach (self::EXTRA as $name => $info) {
            $all[$name] = $info;
        }
        foreach ($all as $name => [$title, $description]) {
            Permission::updateOrCreate(['name' => $name, 'guard_name' => 'api'], ['title' => $title, 'description' => $description]);
        }

        $names = array_keys($all);
        $only = fn (array $prefixes, array $exceptActions = []) => array_values(array_filter($names, function ($n) use ($prefixes, $exceptActions) {
            foreach ($prefixes as $p) {
                if (str_starts_with($n, $p.'.') && ! in_array(substr($n, strlen($p) + 1), $exceptActions, true)) {
                    return true;
                }
            }

            return false;
        }));
        $read = fn (string ...$resources) => array_merge(...array_map(fn ($r) => ["$r.all", "$r.find"], $resources));

        $roles = [
            'admin' => ['Administrador', 'Todo: usuarios, roles, configuración y territorios.', $names],
            'territory_manager' => ['Encargado de territorios', 'Crea y edita territorios, barrios y manzanas, y revisa el avance.', array_merge(
                $only(['territories', 'neighborhoods', 'blocks', 'reports'], ['audit']),
                $read('outings', 'records', 'countries', 'departments', 'cities', 'congregations'), ['territories.map', 'territories.history', 'territories.import', 'notifications.all'],
            )],
            'outing_coordinator' => ['Coordinador de salidas', 'Programa las salidas de la semana y escoge al capitán de cada una.', array_merge(
                $only(['outings'], ['audit', 'delete', 'restore']),
                $read('territories', 'blocks', 'records', 'congregations'),
                ['territories.map', 'territories.history', 'outings.assign_captain', 'outings.mine', 'notifications.all', 'reports.all', 'reports.view.territory_history', 'reports.view.territory_progress', 'reports.view.unworked', 'reports.view.outings'],
            )],
            'captain' => ['Capitán', 'Ve sus salidas y, al terminar, anota qué se trabajó.', array_merge(
                $read('territories', 'blocks', 'outings', 'records'),
                ['territories.map', 'territories.history', 'outings.mine', 'outings.record', 'records.store', 'notifications.all', 'reports.all', 'reports.view.territory_history'],
            )],
            'publisher' => ['Publicador', 'Ve las salidas de la semana y el mapa del territorio donde va a predicar.', array_merge(
                $read('territories', 'blocks', 'outings'), ['territories.map', 'outings.mine', 'notifications.all'],
            )],
        ];

        foreach ($roles as $name => [$title, $description, $permissions]) {
            $role = Role::updateOrCreate(['name' => $name, 'guard_name' => 'api'], ['title' => $title, 'description' => $description]);
            $role->syncPermissions(Permission::whereIn('name', array_unique($permissions))->get());
        }
    }
}
