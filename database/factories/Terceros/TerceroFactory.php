<?php

namespace Database\Factories\Terceros;

use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TipoDocumento;
use App\Models\Terceros\Tercero;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tercero>
 */
class TerceroFactory extends Factory
{
    protected $model = Tercero::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $contador = 0;
        $contador++;

        return [
            'codigo' => 'T-'.str_pad((string) $contador, 5, '0', STR_PAD_LEFT),
            'razon_social' => fake()->company(),
            'tipo_documento' => TipoDocumento::Cuit->value,
            'numero_documento' => self::cuitValido($contador),
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'activo' => true,
        ];
    }

    public function consumidorFinal(): static
    {
        return $this->state([
            'condicion_iva' => CondicionIva::ConsumidorFinal,
            'tipo_documento' => TipoDocumento::Dni->value,
            'numero_documento' => (string) fake()->numberBetween(20000000, 45000000),
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }

    public function con(RolTercero ...$roles): static
    {
        return $this->afterCreating(function (Tercero $tercero) use ($roles): void {
            foreach ($roles as $rol) {
                $tercero->roles()->create(['rol' => $rol]);
            }

            $tercero->load('roles');
        });
    }

    /**
     * Un CUIT distinto por tercero, con el verificador que de verdad cierra.
     *
     * Inventar un número cualquiera haría fallar cualquier prueba que después
     * lo lea como Cuit, así que se calcula igual que en el dominio.
     */
    private static function cuitValido(int $semilla): string
    {
        $diez = '30'.str_pad((string) (10000000 + $semilla), 8, '0', STR_PAD_LEFT);
        $pesos = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;

        foreach ($pesos as $posicion => $peso) {
            $suma += ((int) $diez[$posicion]) * $peso;
        }

        $resto = 11 - ($suma % 11);

        // Si el resto da 10 ese número no se asigna: se corre al siguiente.
        return $resto === 10
            ? self::cuitValido($semilla + 1)
            : $diez.($resto === 11 ? 0 : $resto);
    }
}
