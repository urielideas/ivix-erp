<?php

namespace Database\Factories\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Tesoreria\TipoCuenta;
use App\Models\Tesoreria\CuentaTesoreria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CuentaTesoreria>
 */
class CuentaTesoreriaFactory extends Factory
{
    protected $model = CuentaTesoreria::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => mb_strtoupper($this->faker->unique()->bothify('CTA-###')),
            'nombre' => $this->faker->words(2, true),
            'tipo' => TipoCuenta::Caja,
            'moneda' => Moneda::Ars,
            'activa' => true,
        ];
    }

    public function banco(): self
    {
        return $this->state(fn (): array => [
            'tipo' => TipoCuenta::Banco,
            'banco' => $this->faker->company(),
        ]);
    }
}
