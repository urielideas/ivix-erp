<?php

namespace Database\Factories\Acceso;

use App\Dominio\Acceso\Permiso;
use App\Models\Acceso\Rol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rol>
 */
class RolFactory extends Factory
{
    protected $model = Rol::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $contador = 0;
        $contador++;

        return [
            'nombre' => 'Rol '.$contador,
            'es_administrador' => false,
        ];
    }

    public function administrador(): static
    {
        return $this->state(['nombre' => 'Administración', 'es_administrador' => true]);
    }

    public function con(Permiso ...$permisos): static
    {
        return $this->afterCreating(fn (Rol $rol) => $rol->dar(...$permisos));
    }
}
