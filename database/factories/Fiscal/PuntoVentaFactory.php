<?php

namespace Database\Factories\Fiscal;

use App\Dominio\Fiscal\ModalidadPuntoVenta;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PuntoVenta>
 */
class PuntoVentaFactory extends Factory
{
    protected $model = PuntoVenta::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $numero = 0;
        $numero++;

        return [
            'empresa_id' => Empresa::factory(),
            'numero' => $numero,
            'descripcion' => 'Punto de venta '.$numero,
            'modalidad' => ModalidadPuntoVenta::Electronico,
            'activo' => true,
        ];
    }

    public function manual(): static
    {
        return $this->state(['modalidad' => ModalidadPuntoVenta::Manual]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
