<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\Api\AddendumController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployerController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\LinkController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\MyPayslipController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\PayslipUploadController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SlideController;
use App\Http\Controllers\Api\StatementController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VisitController;
use App\Services\RbacService;
use Illuminate\Support\Facades\Route;

$permission = fn (PermissionEnum $permission): string => 'permission:'.$permission->name;
$superAdmin = 'role:'.RbacService::superAdminRoleName();

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () use ($permission, $superAdmin) {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profile/password', [AuthController::class, 'changePassword']);
    Route::get('/visits', [VisitController::class, 'index'])->middleware($permission(PermissionEnum::VisitIndex));

    Route::prefix('slides')->middleware($permission(PermissionEnum::Slide))->controller(SlideController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{slide}', 'update');
        Route::delete('/{slide}', 'destroy');
    });

    Route::prefix('links')->middleware($permission(PermissionEnum::Link))->controller(LinkController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{link}', 'update');
        Route::delete('/{link}', 'destroy');
    });

    Route::prefix('news')->middleware($permission(PermissionEnum::News))->controller(NewsController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{news}', 'show');
        Route::put('/{news}', 'update');
        Route::delete('/{news}', 'destroy');
    });

    Route::prefix('employers')->middleware($permission(PermissionEnum::Employer))->controller(EmployerController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{employer}', 'update');
    });

    Route::middleware($permission(PermissionEnum::Project))->group(function () {
        Route::controller(ProjectController::class)->group(function () {
            Route::get('/projects', 'index');
            Route::get('/projects/options', 'options');
            Route::get('/projects/export', 'export');
            Route::post('/projects/import', 'import');
            Route::get('/projects/{project}', 'show');
            Route::post('/projects', 'store');
            Route::put('/projects/{project}', 'update');
            Route::patch('/projects/{project}/system-status', 'updateSystemStatus');
        });

        Route::controller(AddendumController::class)->group(function () {
            Route::get('/addenda/export', 'export');
            Route::post('/addenda/import', 'import');
            Route::get('/projects/{project}/addenda', 'index');
            Route::post('/projects/{project}/addenda', 'store');
            Route::put('/addenda/{addendum}', 'update');
            Route::delete('/addenda/{addendum}', 'destroy');
        });
    });

    Route::middleware($permission(PermissionEnum::Statement))->controller(StatementController::class)->group(function () {
        Route::get('/statements/export', 'export');
        Route::post('/statements/import', 'import');
        Route::get('/projects/{project}/statements', 'index');
        Route::post('/projects/{project}/statements', 'store');
        Route::get('/statements/{statement}', 'show');
        Route::put('/statements/{statement}', 'update');
        Route::post('/statements/{statement}/items', 'storeItem');
        Route::put('/statement-items/{statementItem}', 'updateItem');
        Route::delete('/statement-items/{statementItem}', 'destroyItem');
    });

    Route::middleware($superAdmin)->group(function () {
        Route::post('/maintenance', MaintenanceController::class)->middleware('throttle:5,1');

        Route::put('/users/{user}/password', [UserController::class, 'updatePassword']);

        Route::prefix('roles')->controller(RoleController::class)->group(function () {
            Route::get('/permissions', 'permissions');
            Route::get('/users', 'users');
            Route::get('/', 'index');
            Route::post('/', 'create');
            Route::put('/{role}', 'update');
            Route::put('/{role}/permissions', 'syncPermissions');
            Route::put('/{role}/users', 'syncUsers');
        });
    });

    Route::prefix('users')->group(function () use ($permission) {
        Route::post('/import', [UserController::class, 'import'])->middleware($permission(PermissionEnum::UserManager));

        Route::middleware($permission(PermissionEnum::UserIndex))->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::get('/export', [UserController::class, 'export']);
        });
    });

    Route::prefix('payslips')->group(function () use ($permission) {
        Route::middleware($permission(PermissionEnum::Payslip))->group(function () {
            Route::get('/uploads', [PayslipUploadController::class, 'index']);
            Route::post('/uploads', [PayslipUploadController::class, 'store']);
            Route::get('/uploads/{upload}', [PayslipUploadController::class, 'show']);
            Route::patch('/uploads/{upload}/status', [PayslipUploadController::class, 'updateStatus']);
            Route::get('/uploads/{upload}/payslips/{payslip}', [PayslipUploadController::class, 'showPayslip']);
        });

        Route::prefix('mine')->controller(MyPayslipController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('/{payslip}', 'show');
        });
    });
});

Route::get('/', [HomeController::class, 'index']);
Route::get('/dashboard-charts', [HomeController::class, 'charts']);

// فهرست و جزئیات عمومی اخبار (بدون نیاز به ورود) برای صفحهٔ آرشیو و صفحهٔ خبر.
Route::get('/news-feed', [NewsController::class, 'publicFeed']);
Route::get('/news-feed/{news}', [NewsController::class, 'publicShow']);
