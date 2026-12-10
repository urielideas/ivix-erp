<?php

namespace Database\Factories\Contabilidad;

use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\AsientoRenglon;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AsientoRenglon>
 */
class AsientoRenglonFactory extends Factory
{
    protected $model = AsientoRenglon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asiento_id' => Asiento::factory(),
            'orden' => 1,
            'plan_cuenta_id' => PlanCuenta::factory()->imputable(),
            'debe' => 10000,
            'haber' => 0,
        ];
    }

    public function alDebe(int $centavos): static
    {
        return $this->state(['debe' => $centavos, 'haber' => 0]);
    }

    public function alHaber(int $centavos): static
    {
        return $this->state(['debe' => 0, 'haber' => $centavos]);
    }
}
