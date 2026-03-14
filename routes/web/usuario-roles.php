<?php

use App\Http\Controllers\UsuarioRolController;
use Illuminate\Support\Facades\Route;

// Rutas de Roles de Usuario por Módulo
Route::prefix('usuario-roles')->name('usuario-roles.')->group(function () {
    
    // CRUD básico
    Route::get('/', [UsuarioRolController::class, 'index'])->name('index');
    Route::get('/create', [UsuarioRolController::class, 'create'])->name('create');
    Route::post('/', [UsuarioRolController::class, 'store'])->name('store');
    Route::get('/{usuarioRol}', [UsuarioRolController::class, 'show'])->name('show');
    Route::get('/{usuarioRol}/edit', [UsuarioRolController::class, 'edit'])->name('edit');
    Route::put('/{usuarioRol}', [UsuarioRolController::class, 'update'])->name('update');
    Route::delete('/{usuarioRol}', [UsuarioRolController::class, 'destroy'])->name('destroy');
    
    // Acciones adicionales
    Route::post('/{usuarioRol}/toggle-permission', [UsuarioRolController::class, 'togglePermission'])->name('toggle-permission');
    
    // API endpoints
    Route::get('/api/search', [UsuarioRolController::class, 'apiIndex'])->name('api.search');
    Route::get('/api/modulos/{moduloId}/menu-items', [UsuarioRolController::class, 'getMenuItemsByModule'])->name('api.menu-items');
    Route::get('/api/usuarios/{usuarioId}/roles', [UsuarioRolController::class, 'getRolesByUser'])->name('api.roles-by-user');
});
