<?php

namespace Database\Seeders;

use App\Models\Acceso\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * El primer usuario, para poder entrar al panel en desarrollo.
 *
 * La contraseña sale del entorno y no del código: así este seeder puede
 * correrse también en el servidor sin dejar una clave conocida escrita en el
 * repositorio. Sin la variable no crea nada.
 */
class UsuarioInicialSeeder extends Seeder
{
    public function run(): void
    {
        $correo = env('ERP_USUARIO_INICIAL');
        $clave = env('ERP_CLAVE_INICIAL');

        if ($correo === null || $clave === null) {
            $this->command?->warn(
                'Sin ERP_USUARIO_INICIAL y ERP_CLAVE_INICIAL en el entorno no se crea ningún usuario.',
            );

            return;
        }

        $administracion = Rol::query()->where('es_administrador', true)->first();

        User::query()->updateOrCreate(
            ['email' => $correo],
            [
                'name' => 'Administración',
                'password' => Hash::make($clave),
                'rol_id' => $administracion?->id,
                'activo' => true,
            ],
        );

        $this->command?->info("Usuario {$correo} listo.");
    }
}
