<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Parametrizacion\RoleController;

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
