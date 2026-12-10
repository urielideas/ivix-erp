<?php

namespace Database\Factories\Inventario;

use App\Models\Inventario\Deposito;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deposito>
 */
class DepositoFactory extends Factory
{
    protected $model = Deposito::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => mb_strtoupper($this->faker->unique()->bothify('DEP###')),
            'nombre' => 'Depósito '.$this->faker->city(),
            'activo' => true,
        ];
    }
}
