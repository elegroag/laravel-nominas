<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuloSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('modulo')->insert([
            [
                'nombre' => 'Dashboard',
                'icono' => 'home',
                'color' => '#4e73df',
                'orden' => 1,
                'activo' => true,
            ],
            [
                'nombre' => 'Gestión Humana',
                'icono' => 'users',
                'color' => '#1cc88a',
                'orden' => 2,
                'activo' => true,
            ],
            [
                'nombre' => 'Nómina',
                'icono' => 'wallet',
                'color' => '#36b9cc',
                'orden' => 3,
                'activo' => true,
            ],
            [
                'nombre' => 'Configuración',
                'icono' => 'cog',
                'color' => '#f6c23e',
                'orden' => 4,
                'activo' => true,
            ],
        ]);
    }
}
