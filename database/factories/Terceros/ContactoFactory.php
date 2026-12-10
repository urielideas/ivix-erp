<?php

namespace Database\Factories\Terceros;

use App\Models\Terceros\Contacto;
use App\Models\Terceros\Tercero;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contacto>
 */
class ContactoFactory extends Factory
{
    protected $model = Contacto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tercero_id' => Tercero::factory(),
            'nombre' => fake()->name(),
            'email' => fake()->safeEmail(),
            'telefono' => fake()->phoneNumber(),
        ];
    }

    public function principal(): static
    {
        return $this->state([
            'es_principal' => true,
            'recibe_comprobantes' => true,
            'recibe_posventa' => true,
        ]);
    }

    public function para(Tercero $tercero): static
    {
        return $this->state(['tercero_id' => $tercero->id]);
    }
}
