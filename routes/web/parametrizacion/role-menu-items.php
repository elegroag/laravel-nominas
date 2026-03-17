<?php

use App\Http\Controllers\Parametrizacion\RoleMenuItemController;
use Illuminate\Support\Facades\Route;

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
