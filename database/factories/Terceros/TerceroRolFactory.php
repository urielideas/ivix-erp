<?php

namespace Database\Factories\Terceros;

use App\Dominio\Terceros\RolTercero;
use App\Models\Terceros\Tercero;
use App\Models\Terceros\TerceroRol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TerceroRol>
 */
class TerceroRolFactory extends Factory
{
    protected $model = TerceroRol::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tercero_id' => Tercero::factory(),
            'rol' => RolTercero::Cliente,
            'activo' => true,
        ];
    }

    public function de(RolTercero $rol): static
    {
        return $this->state(['rol' => $rol]);
    }

    public function conLimite(int $centavos, int $diasPago = 30): static
    {
        return $this->state(['limite_credito' => $centavos, 'dias_pago' => $diasPago]);
    }
}
