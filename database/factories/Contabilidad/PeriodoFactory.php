<?php

namespace Database\Factories\Contabilidad;

use App\Dominio\Contabilidad\EstadoPeriodo;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periodo>
 */
class PeriodoFactory extends Factory
{
    protected $model = Periodo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ejercicio_id' => Ejercicio::factory(),
            'desde' => CarbonImmutable::create(2021, 1, 1),
            'hasta' => CarbonImmutable::create(2021, 1, 31),
            'estado' => EstadoPeriodo::Abierto,
        ];
    }

    public function cerrado(): static
    {
        return $this->state([
            'estado' => EstadoPeriodo::Cerrado,
            'cerrado_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * El mes que contiene a la fecha dada.
     */
    public function delMesDe(CarbonImmutable $fecha): static
    {
        return $this->state([
            'desde' => $fecha->startOfMonth(),
            'hasta' => $fecha->endOfMonth(),
        ]);
    }
}
