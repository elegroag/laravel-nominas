<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolMenuItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Asignar permisos al ADMIN (Ver todo)
        $menuItems = DB::table('menu_item')->pluck('id');
        
        foreach ($menuItems as $menuItemId) {
            DB::table('rol_menu_item')->insert([
                'rol_id' => 1, // ADMIN
                'menu_item_id' => $menuItemId,
                'per_crear' => true,
                'per_editar' => true,
                'per_eliminar' => true,
            ]);
        }

        // Asignar permisos al CONTADOR (Solo módulo Nómina y Gestión Humana)
        $contadorMenuItems = DB::table('menu_item')
            ->whereIn('modulo_id', [2, 3]) // Módulos de Gestión Humana y Nómina
            ->pluck('id');

        foreach ($contadorMenuItems as $menuItemId) {
            DB::table('rol_menu_item')->insert([
                'rol_id' => 2, // CONTADOR
                'menu_item_id' => $menuItemId,
                'per_crear' => true,
                'per_editar' => true,
                'per_eliminar' => false,
            ]);
        }

        // Asignar permisos al EMPLEADO (Solo visualización limitada)
        $empleadoMenuItems = DB::table('menu_item')
            ->where('etiqueta', 'like', '%Histórico%')
            ->orWhere('etiqueta', 'like', '%Novedades%')
            ->pluck('id');

        foreach ($empleadoMenuItems as $menuItemId) {
            DB::table('rol_menu_item')->insert([
                'rol_id' => 3, // EMPLEADO
                'menu_item_id' => $menuItemId,
                'per_crear' => false,
                'per_editar' => false,
                'per_eliminar' => false,
            ]);
        }
    }
}
