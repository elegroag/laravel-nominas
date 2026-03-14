<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Rutas de Perfil de Usuario (requieren autenticación)
Route::prefix('profile')->name('profile.')->middleware(['auth'])->group(function () {
    
    // Vista principal del perfil
    Route::get('/', [ProfileController::class, 'index'])->name('index');
    
    // Edición del perfil
    Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    
    // Cambio de contraseña
    Route::get('/change-password', [ProfileController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [ProfileController::class, 'changePassword'])->name('change-password.post');
    
    // Historial de accesos
    Route::get('/access-history', [ProfileController::class, 'accessHistory'])->name('access-history');
    
    // Roles y permisos
    Route::get('/roles-and-permissions', [ProfileController::class, 'rolesAndPermissions'])->name('roles-and-permissions');
    
    // API endpoint para actualizar último acceso
    Route::post('/update-last-access', [ProfileController::class, 'updateLastAccess'])->name('update-last-access');
});
