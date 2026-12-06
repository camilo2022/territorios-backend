<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\CongregationController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\DoNotVisitController;
use App\Http\Controllers\MeetingPointController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NeighborhoodController;
use App\Http\Controllers\OutingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubmoduleController;
use App\Http\Controllers\TerritoryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
 * Mismo estilo de rutas que kanri-backend: /{recurso}/all · find/{id} · store · update/{id} · delete/{id} · restore/{id} · audit/{id}.
 * Todo (salvo el login) va con auth:sanctum y un permiso `recurso.accion` validado por el middleware `permission`.
 */

/** Registra el CRUD estándar de un recurso. $permission es el prefijo de los permisos (ej. 'territories'). */
$crud = function (string $prefix, string $controller, string $permission, string $model, array $only = ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit'], array $allOr = []): void {
    Route::prefix($prefix)->group(function () use ($controller, $permission, $model, $only, $allOr) {
        $perm = fn (string $action, array $extra = []) => 'permission:'.implode('|', array_merge(["{$permission}.{$action}"], $extra));

        in_array('all', $only) && Route::get('/all', [$controller, 'all'])->middleware($perm('all', $allOr));
        in_array('find', $only) && Route::get('/find/{id}', [$controller, 'find'])->middleware($perm('find', $allOr));
        in_array('store', $only) && Route::post('/store', [$controller, 'store'])->middleware($perm('store'));
        in_array('update', $only) && Route::put('/update/{id}', [$controller, 'update'])->middleware($perm('update'));
        in_array('delete', $only) && Route::delete('/delete/{id}', [$controller, 'delete'])->middleware($perm('delete'));
        in_array('restore', $only) && Route::patch('/restore/{id}', [$controller, 'restore'])->middleware($perm('restore'));
        in_array('audit', $only) && Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', $model)->middleware($perm('audit'));
    });
};

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', 'logout');
        Route::get('/user', 'user');
    });
});

Route::middleware('auth:sanctum')->group(function () use ($crud) {
    // Seguridad
    Route::prefix('users')->group(function () {
        Route::get('/options', [UserController::class, 'options'])->middleware('permission:users.all|outings.assign_captain');
    });
    $crud('users', UserController::class, 'users', \App\Models\User::class);
    Route::prefix('authorization')->group(function () use ($crud) {
        $crud('roles', RoleController::class, 'authorization.roles', \App\Models\Role::class, ['all', 'find', 'store', 'update', 'audit']);
        $crud('permissions', PermissionController::class, 'authorization.permissions', \App\Models\Permission::class, ['all', 'find', 'store', 'update', 'audit']);
    });
    Route::prefix('navegation')->group(function () use ($crud) {
        $crud('modules', ModuleController::class, 'navegation.modules', \App\Models\Module::class);
        $crud('submodules', SubmoduleController::class, 'navegation.submodules', \App\Models\Submodule::class);
    });
    Route::get('/audits/all', [AuditController::class, 'index'])->middleware('permission:audits.all');

    // Notificaciones (pantalla "Eventos" y campana)
    Route::get('/notifications/all', [NotificationController::class, 'all'])->middleware('permission:notifications.all');
    Route::post('/notifications/read', [NotificationController::class, 'read'])->middleware('permission:notifications.all');

    // Ubicación: País → Departamento → Ciudad → Barrio (con sus manzanas). /geo/* son búsquedas rápidas para los selectores.
    Route::get('/geo/countries', [GeoController::class, 'countries']);
    Route::get('/geo/departments', [GeoController::class, 'departments']);
    Route::get('/geo/cities', [GeoController::class, 'cities']);
    $crud('countries', CountryController::class, 'countries', \App\Models\Country::class);
    $crud('departments', DepartmentController::class, 'departments', \App\Models\Department::class);
    $crud('cities', CityController::class, 'cities', \App\Models\City::class);
    Route::get('/neighborhoods/map/{id}', [NeighborhoodController::class, 'map'])->middleware('permission:neighborhoods.find|territories.store|congregations.update');
    Route::post('/neighborhoods/osm_blocks/{id}', [NeighborhoodController::class, 'osmBlocks'])->middleware(['permission:blocks.store', 'throttle:6,1']);

    // Congregaciones: barrios asignados (todo o parte, por manzana) y usuarios
    Route::post('/congregations/assign_neighborhood/{id}', [CongregationController::class, 'assignNeighborhood'])->middleware('permission:congregations.update');
    Route::delete('/congregations/unassign_neighborhood/{id}', [CongregationController::class, 'unassignNeighborhood'])->middleware('permission:congregations.update');
    Route::get('/congregations/neighborhood_options/{id}', [CongregationController::class, 'neighborhoodOptions'])->middleware('permission:congregations.update');
    Route::put('/congregations/users/{id}', [CongregationController::class, 'users'])->middleware('permission:congregations.update');
    $crud('congregations', CongregationController::class, 'congregations', \App\Models\Congregation::class, allOr: ['territories.store', 'outings.store', 'territories.map']);

    // Territorios
    Route::put('/territories/blocks/{id}', [TerritoryController::class, 'blocks'])->middleware('permission:territories.update|territories.store');
    Route::get('/territories/map', [TerritoryController::class, 'map'])->middleware('permission:territories.map');
    Route::get('/territories/map/{id}', [TerritoryController::class, 'mapOne'])->middleware('permission:territories.find');
    Route::get('/territories/history/{id}', [TerritoryController::class, 'history'])->middleware('permission:territories.history');
    Route::post('/territories/import', [TerritoryController::class, 'import'])->middleware('permission:territories.import');
    $crud('territories', TerritoryController::class, 'territories', \App\Models\Territory::class, allOr: ['outings.store', 'outings.update']);
    // Mapa general por manzanas
    Route::get('/blocks/map', [BlockController::class, 'map'])->middleware('permission:territories.map');
    $crud('neighborhoods', NeighborhoodController::class, 'neighborhoods', \App\Models\Neighborhood::class, allOr: ['territories.store', 'congregations.update']);
    $crud('blocks', BlockController::class, 'blocks', \App\Models\Block::class);
    $crud('do_not_visit', DoNotVisitController::class, 'do_not_visit', \App\Models\DoNotVisit::class);

    // Programación
    $crud('meeting_points', MeetingPointController::class, 'meeting_points', \App\Models\MeetingPoint::class, allOr: ['outings.store', 'outings.update']);
    Route::get('/outings/mine', [OutingController::class, 'mine'])->middleware('permission:outings.mine|outings.all');
    Route::get('/outings/suggestions', [OutingController::class, 'suggestions'])->middleware('permission:outings.store');
    Route::get('/outings/pending_blocks/{territory}', [OutingController::class, 'pendingBlocks'])->middleware('permission:outings.store|outings.update');
    Route::post('/outings/record/{id}', [OutingController::class, 'record'])->middleware('permission:outings.record');
    $crud('outings', OutingController::class, 'outings', \App\Models\Outing::class, ['all', 'find', 'store', 'update', 'delete', 'restore', 'audit']);

    // Registro
    $crud('records', RecordController::class, 'records', \App\Models\PreachingRecord::class, ['all', 'find', 'store', 'audit']);

    // Reportes
    // Reportes dinámicos (tabla `reports`; cada uno con su permiso reports.view.*) y tarjeta PDF
    Route::prefix('reports')->group(function () {
        Route::get('/all', [ReportController::class, 'all'])->middleware('permission:reports.all');
        Route::get('/find/{id}', [ReportController::class, 'find'])->middleware('permission:reports.all');
        Route::post('/{id}/generate', [ReportController::class, 'generate'])->middleware('permission:reports.all');
        Route::get('/territory/{id}/pdf', [ReportController::class, 'territoryPdf'])->middleware('permission:reports.pdf');
    });

    // Configuración
    Route::get('/settings/all', [SettingController::class, 'all'])->middleware('permission:settings.all');
    Route::put('/settings/update', [SettingController::class, 'update'])->middleware('permission:settings.update');
});
