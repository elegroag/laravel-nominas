<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('=== SELECCIÓN DE SEEDERS ===');
        $this->command->info('1. Seeders de Fase V1 (Nómina y Parámetros)');
        $this->command->info('2. Seeders de Fase V2 (Usuarios y Roles por Módulo)');
        $this->command->info('3. Seeders Completos (Todas las fases)');
        $this->command->newLine();

        // Preguntar al usuario qué seeders ejecutar
        $opcion = $this->command->choice(
            '¿Qué seeders deseas ejecutar?',
            [
                '1' => 'Fase V1 - Nómina y Parámetros',
                '2' => 'Fase V2 - Usuarios y Roles por Módulo',
                '3' => 'Todas las fases (Completo)',
                '4' => 'Seeders individuales (Avanzado)'
            ],
            '3'
        );

        DB::beginTransaction();

        try {
            switch ($opcion) {
                case '1':
                    $this->runFaseV1();
                    break;
                case '2':
                    $this->runFaseV2();
                    break;
                case '3':
                    $this->runCompleto();
                    break;
                case '4':
                    $this->runIndividuales();
                    break;
            }

            DB::commit();
            $this->command->info('✅ Seeders ejecutados exitosamente!');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ Error ejecutando seeders: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Run Fase V1 seeders (Nómina y Parámetros).
     */
    protected function runFaseV1(): void
    {
        $this->command->info('=== EJECUTANDO SEEDERS FASE V1 ===');
        $this->command->info('Módulos: Nómina y Parámetros');
        $this->command->newLine();

        $this->call([
            EmpresaSeeder::class,
            CentroCostoSeeder::class,
            CargoSeeder::class,
            TipoContratoSeeder::class,
            TablaParametroSeeder::class,
            ConceptoSeeder::class,
            EmpleadoSeeder::class,
            ContratoSeeder::class,
            BancoEmpleadoSeeder::class,
            PeriodoNominaSeeder::class,
            TipoNovedadSeeder::class,
            OperadorSSSeeder::class,
            AfiliacionSSSeeder::class,
        ]);
    }

    /**
     * Run Fase V2 seeders (Usuarios y Roles por Módulo).
     */
    protected function runFaseV2(): void
    {
        $this->command->info('=== EJECUTANDO SEEDERS FASE V2 ===');
        $this->command->info('Módulos: Usuarios y Roles por Módulo');
        $this->command->newLine();

        $this->call([
            EmpleadoSeeder::class,
            ModuloSeeder::class,
            MenuItemSeeder::class,
            RolSeeder::class,
            UsuarioSeeder::class,
            UsuarioRolSeeder::class,
            AuditoriaSeeder::class,
        ]);
    }

    /**
     * Run all seeders (Complete system).
     */
    protected function runCompleto(): void
    {
        $this->command->info('=== EJECUTANDO SEEDERS COMPLETOS ===');
        $this->command->info('Todas las fases del sistema');
        $this->command->newLine();

        // Primero Fase V1
        $this->runFaseV1();
        $this->command->newLine();

        // Luego Fase V2
        $this->runFaseV2();
    }

    /**
     * Run individual seeders (Advanced).
     */
    protected function runIndividuales(): void
    {
        $this->command->info('=== SEEDERS INDIVIDUALES DISPONIBLES ===');
        $this->command->newLine();

        $seeders = [
            '1' => 'EmpresaSeeder',
            '2' => 'CentroCostoSeeder',
            '3' => 'CargoSeeder',
            '4' => 'TipoContratoSeeder',
            '5' => 'TablaParametroSeeder',
            '6' => 'ConceptoSeeder',
            '7' => 'EmpleadoSeeder',
            '8' => 'ContratoSeeder',
            '9' => 'BancoEmpleadoSeeder',
            '10' => 'PeriodoNominaSeeder',
            '11' => 'TipoNovedadSeeder',
            '12' => 'OperadorSSSeeder',
            '13' => 'AfiliacionSSSeeder',
            '14' => 'ModuloSeeder',
            '15' => 'MenuItemSeeder',
            '16' => 'RolSeeder',
            '17' => 'UsuarioSeeder',
            '18' => 'RolMenuItemSeeder',
            '19' => 'UsuarioRolSeeder',
            '20' => 'AuditoriaSeeder',
            '21' => 'V2DatabaseSeeder (Fase V2 completa)',
            '22' => 'Todos (Completo)',
        ];

        foreach ($seeders as $key => $seeder) {
            $this->command->info("{$key}. {$seeder}");
        }

        $seleccion = $this->command->ask('Ingresa los números de los seeders a ejecutar (separados por coma)');

        $seleccionados = explode(',', $seleccion);

        foreach ($seleccionados as $seleccionado) {
            $seleccionado = trim($seleccionado);

            if (isset($seeders[$seleccionado])) {
                $nombreSeeder = $seeders[$seleccionado];

                if ($seleccionado === '21') {
                    $this->runFaseV2();
                } elseif ($seleccionado === '22') {
                    $this->runCompleto();
                } else {
                    $this->command->info("Ejecutando {$nombreSeeder}...");
                    $this->call($nombreSeeder);
                }
            } else {
                $this->command->error("Opción inválida: {$seleccionado}");
            }
        }
    }
}
