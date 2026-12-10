<?php

namespace Database\Factories\Inventario;

use App\Dominio\Inventario\TipoProducto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Inventario\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => mb_strtoupper($this->faker->unique()->bothify('???-####')),
            'nombre' => $this->faker->words(3, true),
            'tipo' => TipoProducto::Bien,
            'lleva_serie' => false,
            'unidad' => 'unidad',
            'garantia_meses' => 0,
            'precio_lista' => $this->faker->numberBetween(1_000_00, 9_000_000_00),
            'alicuota_iva' => AlicuotaIva::Veintiuno,
            'activo' => true,
        ];
    }

    public function conSerie(int $garantiaMeses = 12): self
    {
        return $this->state(fn (): array => [
            'lleva_serie' => true,
            'garantia_meses' => $garantiaMeses,
        ]);
    }

    public function servicio(): self
    {
        return $this->state(fn (): array => [
            'tipo' => TipoProducto::Servicio,
            'lleva_serie' => false,
        ]);
    }
}
