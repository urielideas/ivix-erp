<?php

namespace Database\Factories\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asiento>
 */
class AsientoFactory extends Factory
{
    protected $model = Asiento::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ejercicio_id' => Ejercicio::factory(),
            'fecha' => CarbonImmutable::create(2021, 1, 15),
            'concepto' => ucfirst(fake()->words(3, true)),
            'moneda' => Moneda::Ars,
            'tipo' => TipoAsiento::Normal,
            'estado' => EstadoAsiento::Borrador,
        ];
    }

    /**
     * El número sale del contador del ejercicio, igual que en producción.
     *
     * Si la factory numerara por su cuenta, un asiento de prueba y uno
     * registrado de verdad terminarían peleando por el mismo número contra el
     * índice único. Pasó, y por eso está acá.
     */
    public function configure(): static
    {
        return $this
            ->afterMaking(function (Asiento $asiento): void {
                if ($asiento->numero === null) {
                    $asiento->numero = $this->ultimoDelEjercicio($asiento->ejercicio_id) + 1;
                }
            })
            ->afterCreating(function (Asiento $asiento): void {
                Ejercicio::query()
                    ->whereKey($asiento->ejercicio_id)
                    ->where('ultimo_asiento', '<', $asiento->numero)
                    ->update(['ultimo_asiento' => $asiento->numero]);
            });
    }

    public function registrado(): static
    {
        return $this->state([
            'estado' => EstadoAsiento::Registrado,
            'registrado_at' => CarbonImmutable::now(),
        ]);
    }

    private function ultimoDelEjercicio(?int $ejercicioId): int
    {
        if ($ejercicioId === null) {
            return 0;
        }

        return (int) Ejercicio::query()->whereKey($ejercicioId)->value('ultimo_asiento');
    }
}
