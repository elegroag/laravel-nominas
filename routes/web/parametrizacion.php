<?php

use App\Http\Controllers\Parametrizacion\RoleController;
use App\Http\Controllers\Parametrizacion\ModuleController;
use App\Http\Controllers\Parametrizacion\MenuItemController;
use App\Http\Controllers\Parametrizacion\RoleMenuItemController;
use Illuminate\Support\Facades\Route;

// Rutas de Parametrización - Roles
Route::prefix('parametrizacion')->name('parametrizacion.')->group(function () {

    // Roles
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{rol}', [RoleController::class, 'show'])->name('show');
        Route::get('/{rol}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{rol}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{rol}', [RoleController::class, 'destroy'])->name('destroy');

        // API para selects
        Route::get('/api/search', [RoleController::class, 'apiIndex'])->name('api.search');
    });

    // Módulos
    Route::prefix('modulos')->name('modulos.')->group(function () {
        Route::get('/', [ModuleController::class, 'index'])->name('index');
        Route::get('/create', [ModuleController::class, 'create'])->name('create');
        Route::post('/', [ModuleController::class, 'store'])->name('store');
        Route::get('/{modulo}', [ModuleController::class, 'show'])->name('show');
        Route::get('/{modulo}/edit', [ModuleController::class, 'edit'])->name('edit');
        Route::put('/{modulo}', [ModuleController::class, 'update'])->name('update');
        Route::delete('/{modulo}', [ModuleController::class, 'destroy'])->name('destroy');

        // Acciones adicionales
        Route::post('/{modulo}/toggle-status', [ModuleController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/reorder', [ModuleController::class, 'reorder'])->name('reorder');

        // API para selects
        Route::get('/api/search', [ModuleController::class, 'apiIndex'])->name('api.search');
    });

    // Menu Items
    Route::prefix('menu-items')->name('menu-items.')->group(function () {
        Route::get('/', [MenuItemController::class, 'index'])->name('index');
        Route::get('/create', [MenuItemController::class, 'create'])->name('create');
        Route::post('/', [MenuItemController::class, 'store'])->name('store');
        Route::get('/{menuItem}', [MenuItemController::class, 'show'])->name('show');
        Route::get('/{menuItem}/edit', [MenuItemController::class, 'edit'])->name('edit');
        Route::put('/{menuItem}', [MenuItemController::class, 'update'])->name('update');
        Route::delete('/{menuItem}', [MenuItemController::class, 'destroy'])->name('destroy');

        // Acciones adicionales
        Route::post('/{menuItem}/toggle-status', [MenuItemController::class, 'toggleStatus'])->name('toggle-status');

        // API para selects
        Route::get('/api/search', [MenuItemController::class, 'apiIndex'])->name('api.search');
        Route::get('/tree/{modulo}', [MenuItemController::class, 'tree'])->name('tree');
    });

    // Role Menu Items
    Route::prefix('role-menu-items')->name('role-menu-items.')->group(function () {
        Route::get('/', [RoleMenuItemController::class, 'index'])->name('index');
        Route::get('/create', [RoleMenuItemController::class, 'create'])->name('create');
        Route::post('/', [RoleMenuItemController::class, 'store'])->name('store');
        Route::get('/{rol}', [RoleMenuItemController::class, 'show'])->name('show');
        Route::get('/{rol}/edit', [RoleMenuItemController::class, 'edit'])->name('edit');
        Route::put('/{rol}', [RoleMenuItemController::class, 'update'])->name('update');
        Route::delete('/{rol}', [RoleMenuItemController::class, 'destroy'])->name('destroy');

        // Acciones adicionales
        Route::post('/{rol}/assign', [RoleMenuItemController::class, 'assign'])->name('assign');
        Route::delete('/{rol}/revoke/{menuItem}', [RoleMenuItemController::class, 'revoke'])->name('revoke');

        // API para selects
        Route::get('/api/search', [RoleMenuItemController::class, 'apiIndex'])->name('api.search');
    });
});
