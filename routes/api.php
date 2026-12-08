<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CongregationController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\GenderController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\KingdomHallController;
use App\Http\Controllers\KinshipController;
use App\Http\Controllers\MaritalStatusController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NeighborhoodController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationTypeController;
use App\Http\Controllers\OutingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PersonTypeController;
use App\Http\Controllers\RankController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubmoduleController;
use App\Http\Controllers\TerritoryController;
use App\Http\Controllers\UserController;
use App\Models\Block;
use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\City;
use App\Models\Congregation;
use App\Models\Country;
use App\Models\Department;
use App\Models\Group;
use App\Models\KingdomHall;
use App\Models\Module;
use App\Models\Neighborhood;
use App\Models\NotificationType;
use App\Models\Outing;
use App\Models\Permission;
use App\Models\Person;
use App\Models\PreachingRecord;
use App\Models\Role;
use App\Models\Submodule;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * Mismo estilo que kanri-backend: cada recurso con su prefijo y sus rutas escritas una por una
 * (/all · /find/{id} · /store · /update/{id} · /delete/{id} · /restore/{id} · /audit/{id}).
 * El permiso de cada ruta lo valida el authorize() de su FormRequest (PermissionService), como en kanri.
 */

Route::prefix('/users')->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::get('/options', 'options')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', User::class)->middleware(['auth:sanctum']);
});

Route::prefix('/authorization/roles')->group(function () {
    Route::controller(RoleController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Role::class)->middleware(['auth:sanctum']);
});

Route::prefix('/authorization/permissions')->group(function () {
    Route::controller(PermissionController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Permission::class)->middleware(['auth:sanctum']);
});

Route::prefix('/navegation/modules')->group(function () {
    Route::controller(ModuleController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Module::class)->middleware(['auth:sanctum']);
});

Route::prefix('/navegation/submodules')->group(function () {
    Route::controller(SubmoduleController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Submodule::class)->middleware(['auth:sanctum']);
});

Route::prefix('/people')->group(function () {
    Route::controller(PersonController::class)->group(function () {
        Route::get('/options', 'options')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Person::class)->middleware(['auth:sanctum']);
});

Route::prefix('/groups')->group(function () {
    Route::controller(GroupController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Group::class)->middleware(['auth:sanctum']);
});

Route::prefix('/kingdom_halls')->group(function () {
    Route::controller(KingdomHallController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', KingdomHall::class)->middleware(['auth:sanctum']);
});

Route::prefix('/genders')->group(function () {
    Route::controller(GenderController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Gender::class)->middleware(['auth:sanctum']);
});

Route::prefix('/marital_statuses')->group(function () {
    Route::controller(MaritalStatusController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', MaritalStatus::class)->middleware(['auth:sanctum']);
});

Route::prefix('/kinships')->group(function () {
    Route::controller(KinshipController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Kinship::class)->middleware(['auth:sanctum']);
});

Route::prefix('/ranks')->group(function () {
    Route::controller(RankController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Rank::class)->middleware(['auth:sanctum']);
});

Route::prefix('/assignments')->group(function () {
    Route::controller(AssignmentController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Assignment::class)->middleware(['auth:sanctum']);
});

Route::prefix('/person_types')->group(function () {
    Route::controller(PersonTypeController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', PersonType::class)->middleware(['auth:sanctum']);
});

Route::prefix('/document_types')->group(function () {
    Route::controller(DocumentTypeController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', DocumentType::class)->middleware(['auth:sanctum']);
});

Route::prefix('/countries')->group(function () {
    Route::controller(CountryController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Country::class)->middleware(['auth:sanctum']);
});

Route::prefix('/departments')->group(function () {
    Route::controller(DepartmentController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Department::class)->middleware(['auth:sanctum']);
});

Route::prefix('/cities')->group(function () {
    Route::controller(CityController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', City::class)->middleware(['auth:sanctum']);
});

Route::prefix('/neighborhoods')->group(function () {
    Route::controller(NeighborhoodController::class)->group(function () {
        Route::get('/map/{id}', 'map')->middleware(['auth:sanctum']);
        Route::post('/osm_blocks/{id}', 'osmBlocks')->middleware(['auth:sanctum', 'throttle:6,1']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Neighborhood::class)->middleware(['auth:sanctum']);
});

Route::prefix('/congregations')->group(function () {
    Route::controller(CongregationController::class)->group(function () {
        Route::post('/assign_neighborhood/{id}', 'assignNeighborhood')->middleware(['auth:sanctum']);
        Route::delete('/unassign_neighborhood/{id}', 'unassignNeighborhood')->middleware(['auth:sanctum']);
        Route::get('/neighborhood_options/{id}', 'neighborhoodOptions')->middleware(['auth:sanctum']);
        Route::put('/users/{id}', 'users')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Congregation::class)->middleware(['auth:sanctum']);
});

Route::prefix('/territories')->group(function () {
    Route::controller(TerritoryController::class)->group(function () {
        Route::put('/blocks/{id}', 'blocks')->middleware(['auth:sanctum']);
        Route::get('/map', 'map')->middleware(['auth:sanctum']);
        Route::get('/map/{id}', 'mapOne')->middleware(['auth:sanctum']);
        Route::get('/history/{id}', 'history')->middleware(['auth:sanctum']);
        Route::post('/import', 'import')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Territory::class)->middleware(['auth:sanctum']);
});

Route::prefix('/blocks')->group(function () {
    Route::controller(BlockController::class)->group(function () {
        Route::get('/map', 'map')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Block::class)->middleware(['auth:sanctum']);
});

Route::prefix('/outings')->group(function () {
    Route::controller(OutingController::class)->group(function () {
        Route::get('/mine', 'mine')->middleware(['auth:sanctum']);
        Route::get('/suggestions', 'suggestions')->middleware(['auth:sanctum']);
        Route::get('/pending_blocks/{territory}', 'pendingBlocks')->middleware(['auth:sanctum']);
        Route::post('/record/{id}', 'record')->middleware(['auth:sanctum']);
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
        Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/delete/{id}', 'delete')->middleware(['auth:sanctum']);
        Route::patch('/restore/{id}', 'restore')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', Outing::class)->middleware(['auth:sanctum']);
});

Route::prefix('/records')->group(function () {
    Route::controller(RecordController::class)->group(function () {
        Route::get('/all', 'all')->middleware(['auth:sanctum']);
        Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
        Route::post('/store', 'store')->middleware(['auth:sanctum']);
    });
    Route::get('/audit/{id}', [AuditController::class, 'all'])->defaults('model', PreachingRecord::class)->middleware(['auth:sanctum']);
});

Route::prefix('/auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::post('/logout', 'logout')->middleware(['auth:sanctum']);
    Route::get('/user', 'user')->middleware(['auth:sanctum']);
});

Route::get('/audits/all', [AuditController::class, 'index'])->middleware(['auth:sanctum']);

Route::prefix('/notifications')->controller(NotificationController::class)->group(function () {
    Route::get('/all', 'all')->middleware(['auth:sanctum']);
    Route::patch('/read/{id}', 'read')->middleware(['auth:sanctum']);
    Route::post('/read_all', 'readAll')->middleware(['auth:sanctum']);
});

Route::prefix('/notification_types')->controller(NotificationTypeController::class)->group(function () {
    Route::get('/all', 'all')->middleware(['auth:sanctum']);
    Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
    Route::put('/update/{id}', 'update')->middleware(['auth:sanctum']);
});

Route::prefix('/geo')->controller(GeoController::class)->group(function () {
    Route::get('/countries', 'countries')->middleware(['auth:sanctum']);
    Route::get('/departments', 'departments')->middleware(['auth:sanctum']);
    Route::get('/cities', 'cities')->middleware(['auth:sanctum']);
});

Route::prefix('/reports')->controller(ReportController::class)->group(function () {
    Route::get('/all', 'all')->middleware(['auth:sanctum']);
    Route::get('/find/{id}', 'find')->middleware(['auth:sanctum']);
    Route::post('/{id}/generate', 'generate')->middleware(['auth:sanctum']);
    Route::get('/territory/{id}/pdf', 'territoryPdf')->middleware(['auth:sanctum']);
});

Route::prefix('/settings')->controller(SettingController::class)->group(function () {
    Route::get('/all', 'all')->middleware(['auth:sanctum']);
    Route::put('/update', 'update')->middleware(['auth:sanctum']);
});
