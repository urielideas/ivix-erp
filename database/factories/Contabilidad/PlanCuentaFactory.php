<?php

namespace Database\Factories\Contabilidad;

use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanCuenta>
 */
class PlanCuentaFactory extends Factory
{
    protected $model = PlanCuenta::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => $this->codigoUnico(),
            'nombre' => ucfirst(fake()->words(2, true)),
            'tipo' => TipoCuenta::Activo,
            'imputable' => true,
            'activa' => true,
        ];
    }

    public function imputable(): static
    {
        return $this->state(['imputable' => true, 'activa' => true]);
    }

    /**
     * Una cuenta de agrupación: existe para sumar a sus hijas.
     */
    public function deAgrupacion(): static
    {
        return $this->state(['imputable' => false]);
    }

    /**
     * Una regularizadora: previsión para incobrables, amortización acumulada.
     */
    public function regularizadora(): static
    {
        return $this->state(['regularizadora' => true]);
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }

    public function de(TipoCuenta $tipo): static
    {
        return $this->state(['tipo' => $tipo]);
    }

    /**
     * Un código con la forma del plan, distinto en cada llamada.
     */
    private function codigoUnico(): string
    {
        static $contador = 0;

        return sprintf('9.9.%02d.%03d', intdiv(++$contador, 1000), $contador % 1000);
    }
}
