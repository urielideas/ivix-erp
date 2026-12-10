<?php

namespace Database\Factories\Terceros;

use App\Dominio\Terceros\Provincia;
use App\Dominio\Terceros\TipoDomicilio;
use App\Models\Terceros\Domicilio;
use App\Models\Terceros\Tercero;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domicilio>
 */
class DomicilioFactory extends Factory
{
    protected $model = Domicilio::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tercero_id' => Tercero::factory(),
            'tipo' => TipoDomicilio::Legal,
            'calle' => fake()->streetName(),
            'numero' => (string) fake()->buildingNumber(),
            'localidad' => fake()->city(),
            'provincia' => Provincia::BuenosAires,
            'codigo_postal' => 'B'.fake()->numberBetween(1000, 1900),
            'pais' => 'Argentina',
        ];
    }

    public function de(TipoDomicilio $tipo): static
    {
        return $this->state(['tipo' => $tipo]);
    }

    public function para(Tercero $tercero): static
    {
        return $this->state(['tercero_id' => $tercero->id]);
    }
}
