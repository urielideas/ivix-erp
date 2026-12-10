<?php

namespace Database\Seeders;

use App\Dominio\Acceso\Permiso;
use App\Models\Acceso\Rol;
use Illuminate\Database\Seeder;

/**
 * Los dos roles con los que arranca el sistema.
 *
 * Administración puede todo y no necesita que se le den permisos: cada módulo
 * nuevo queda habilitado solo. Usuario arranca vacío y se le habilita permiso
 * por permiso desde la pantalla de roles.
 */
class AccesoSeeder extends Seeder
{
    public function run(): void
    {
        Rol::query()->updateOrCreate(
            ['nombre' => 'Administración'],
            [
                'descripcion' => 'Acceso total. Incluye los módulos que se agreguen más adelante.',
                'es_administrador' => true,
            ],
        );

        $usuario = Rol::query()->firstOrCreate(
            ['nombre' => 'Usuario'],
            [
                'descripcion' => 'Arranca sin permisos. Se le habilita lo que tenga que usar.',
                'es_administrador' => false,
            ],
        );

        // Lo mínimo para que alguien recién creado vea algo y no una pantalla
        // en blanco que parece un error. Todo lo demás se habilita a mano.
        if ($usuario->wasRecentlyCreated) {
            $usuario->dar(Permiso::TercerosVer);
            $usuario->dar(Permiso::InventarioVer);
            $usuario->dar(Permiso::PosventaVer);
            $usuario->dar(Permiso::VentasVer);
            $usuario->dar(Permiso::TesoreriaVer);
            $usuario->dar(Permiso::ComprasVer);
            $usuario->dar(Permiso::ComercialVer);
        }
    }
}
