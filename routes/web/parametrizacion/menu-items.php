<?php

use App\Http\Controllers\Parametrizacion\MenuItemController;
use Illuminate\Support\Facades\Route;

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
