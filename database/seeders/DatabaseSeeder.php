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
        DB::beginTransaction();
        
        try {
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
                ModuloSeeder::class,
                MenuItemSeeder::class,
                RolSeeder::class,
                UsuarioSeeder::class,
                RolMenuItemSeeder::class,
                UsuarioRolSeeder::class,
            ]);
            
            DB::commit();
            $this->command->info('Database seeded successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Error seeding database: ' . $e->getMessage());
            throw $e;
        }
    }
}
