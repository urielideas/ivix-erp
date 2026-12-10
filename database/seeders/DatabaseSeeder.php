<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AccesoSeeder::class,
            EmpresaSeeder::class,
            PlanDeCuentasSeeder::class,
            UsuarioInicialSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call([
                DemoSeeder::class,
                TercerosDemoSeeder::class,
                InventarioDemoSeeder::class,
                PosventaDemoSeeder::class,
                TesoreriaDemoSeeder::class,
                ComprasDemoSeeder::class,
                ConsultasDelSitioDemoSeeder::class,
            ]);
        }
    }
}
