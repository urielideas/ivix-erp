<?php

namespace Database\Factories\Contabilidad;

use App\Dominio\Contabilidad\EstadoEjercicio;
use App\Models\Contabilidad\Ejercicio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ejercicio>
 */
class EjercicioFactory extends Factory
{
    protected $model = Ejercicio::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $contador = 0;

        $numero = ++$contador;
        $anio = 2020 + $numero;

        return [
            'numero' => $numero,
            'desde' => CarbonImmutable::create($anio, 1, 1),
            'hasta' => CarbonImmutable::create($anio, 12, 31),
            'estado' => EstadoEjercicio::Abierto,
            'ultimo_asiento' => 0,
        ];
    }

    public function abierto(): static
    {
        return $this->state(['estado' => EstadoEjercicio::Abierto]);
    }

    public function cerrado(): static
    {
        return $this->state([
            'estado' => EstadoEjercicio::Cerrado,
            'cerrado_at' => CarbonImmutable::now(),
        ]);
    }

    public function delAnio(int $anio): static
    {
        return $this->state([
            'desde' => CarbonImmutable::create($anio, 1, 1),
            'hasta' => CarbonImmutable::create($anio, 12, 31),
        ]);
    }
}
