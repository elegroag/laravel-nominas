<?php

use App\Http\Controllers\UsuariosController;
use Illuminate\Support\Facades\Route;

// Rutas de Usuarios
Route::prefix('usuarios')->name('usuarios.')->group(function () {
    
    // CRUD básico
    Route::get('/', [UsuariosController::class, 'index'])->name('index');
    Route::get('/create', [UsuariosController::class, 'create'])->name('create');
    Route::post('/', [UsuariosController::class, 'store'])->name('store');
    Route::get('/{usuario}', [UsuariosController::class, 'show'])->name('show');
    Route::get('/{usuario}/edit', [UsuariosController::class, 'edit'])->name('edit');
    Route::put('/{usuario}', [UsuariosController::class, 'update'])->name('update');
    Route::delete('/{usuario}', [UsuariosController::class, 'destroy'])->name('destroy');
    
    // Acciones adicionales
    Route::post('/{usuario}/toggle-status', [UsuariosController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('/{usuario}/reset-password', [UsuariosController::class, 'resetPassword'])->name('reset-password');
    
    // API para selects
    Route::get('/api/search', [UsuariosController::class, 'apiIndex'])->name('api.search');
});
