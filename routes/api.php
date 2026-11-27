<?php

use App\Http\Controllers\Api\V1\AuthenticatedUserController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\Site\ServiceController as SiteServiceController;
use App\Http\Controllers\Api\V1\Site\SettingController as SiteSettingController;
use App\Http\Controllers\Api\V1\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'success' => true,
        'message' => 'API is running.',
    ]))->name('health');

    /* ---- Public website API (read-only, cached, throttled) ---- */
    Route::prefix('site')->name('site.')->middleware('throttle:60,1')->group(function (): void {
        Route::get('/settings', SiteSettingController::class)->name('settings');
        Route::get('/services', [SiteServiceController::class, 'index'])->name('services.index');
        Route::get('/services/{slug}', [SiteServiceController::class, 'show'])->name('services.show');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthenticatedUserController::class, 'show'])->name('auth.me');

        Route::get('/dashboard', DashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
        Route::get('/users/{user}', [UserController::class, 'show'])->middleware('permission:users.view');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete');

        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.create');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.edit');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete');
        Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:roles.view');

        /* ---- Website CMS ---- */
        Route::get('/services', [ServiceController::class, 'index'])->middleware('permission:services.view');
        Route::get('/services/summary', [ServiceController::class, 'summary'])->middleware('permission:services.view');
        Route::post('/services', [ServiceController::class, 'store'])->middleware('permission:services.create');
        Route::get('/services/{service}', [ServiceController::class, 'show'])->middleware('permission:services.view');
        // Multipart uploads arrive as POST + `_method=PUT`; Laravel resolves the spoofed method to this route.
        Route::put('/services/{service}', [ServiceController::class, 'update'])->middleware('permission:services.edit');
        Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])->middleware('permission:services.edit');
        Route::patch('/services/{service}/move/{direction}', [ServiceController::class, 'move'])
            ->whereIn('direction', ['up', 'down'])
            ->middleware('permission:services.edit');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->middleware('permission:services.delete');

        Route::get('/settings', [AdminSiteSettingController::class, 'index'])->middleware('permission:settings.view');
        Route::put('/settings/{group}', [AdminSiteSettingController::class, 'update'])->middleware('permission:settings.edit');
    });
});
