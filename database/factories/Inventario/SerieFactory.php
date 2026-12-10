<?php

namespace Database\Factories\Inventario;

use App\Dominio\Inventario\EstadoSerie;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Serie>
 */
class SerieFactory extends Factory
{
    protected $model = Serie::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory()->conSerie(),
            'numero' => mb_strtoupper($this->faker->unique()->bothify('SN-######')),
            'estado' => EstadoSerie::EnStock,
            'deposito_id' => Deposito::factory(),
        ];
    }
}
