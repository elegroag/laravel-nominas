<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ítems para el Módulo de Gestión Humana
        DB::table('menu_item')->insert([
            [
                'modulo_id' => 2,
                'padre_id' => null,
                'etiqueta' => 'Empleados',
                'descripcion' => 'Gestión de empleados',
                'controller' => 'Empleado',
                'action' => 'Index',
                'ruta_url' => '/empleados',
                'icono' => 'user-tie',
                'es_cabecera' => false,
                'orden' => 1,
                'activo' => true,
            ],
            [
                'modulo_id' => 2,
                'padre_id' => null,
                'etiqueta' => 'Contratos',
                'descripcion' => 'Gestión de contratos',
                'controller' => 'Contrato',
                'action' => 'Index',
                'ruta_url' => '/contratos',
                'icono' => 'file-contract',
                'es_cabecera' => false,
                'orden' => 2,
                'activo' => true,
            ],
        ]);

        // Ítem Padre en Nómina (Procesos de Nómina)
        $menuPadreId = DB::table('menu_item')->insertGetId([
            'modulo_id' => 3,
            'padre_id' => null,
            'etiqueta' => 'Procesos de Nómina',
            'descripcion' => 'Procesos de liquidación y pago',
            'controller' => null,
            'action' => null,
            'ruta_url' => null,
            'icono' => 'cogs',
            'es_cabecera' => false,
            'orden' => 1,
            'activo' => true,
        ]);

        // Subítems de Procesos de Nómina
        DB::table('menu_item')->insert([
            [
                'modulo_id' => 3,
                'padre_id' => $menuPadreId,
                'etiqueta' => 'Liquidación Mensual',
                'descripcion' => 'Liquidación de nómina mensual',
                'controller' => 'Liquidacion',
                'action' => 'Create',
                'ruta_url' => '/liquidacion/create',
                'icono' => 'plus-circle',
                'es_cabecera' => false,
                'orden' => 1,
                'activo' => true,
            ],
            [
                'modulo_id' => 3,
                'padre_id' => $menuPadreId,
                'etiqueta' => 'Histórico de Pagos',
                'descripcion' => 'Historial de liquidaciones y pagos',
                'controller' => 'Liquidacion',
                'action' => 'History',
                'ruta_url' => '/liquidacion/history',
                'icono' => 'history',
                'es_cabecera' => false,
                'orden' => 2,
                'activo' => true,
            ],
            [
                'modulo_id' => 3,
                'padre_id' => $menuPadreId,
                'etiqueta' => 'Novedades',
                'descripcion' => 'Gestión de novedades',
                'controller' => 'Novedad',
                'action' => 'Index',
                'ruta_url' => '/novedades',
                'icono' => 'calendar-plus',
                'es_cabecera' => false,
                'orden' => 3,
                'activo' => true,
            ],
        ]);

        // Ítems de Configuración
        DB::table('menu_item')->insert([
            [
                'modulo_id' => 4,
                'padre_id' => null,
                'etiqueta' => 'Parámetros Globales',
                'descripcion' => 'Configuración de parámetros del sistema',
                'controller' => 'Parametro',
                'action' => 'Edit',
                'ruta_url' => '/parametros',
                'icono' => 'sliders-h',
                'es_cabecera' => false,
                'orden' => 1,
                'activo' => true,
            ],
            [
                'modulo_id' => 4,
                'padre_id' => null,
                'etiqueta' => 'Conceptos',
                'descripcion' => 'Configuración de conceptos de nómina',
                'controller' => 'Concepto',
                'action' => 'Index',
                'ruta_url' => '/conceptos',
                'icono' => 'list-ol',
                'es_cabecera' => false,
                'orden' => 2,
                'activo' => true,
            ],
        ]);
    }
}
