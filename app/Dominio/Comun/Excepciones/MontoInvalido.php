<?php

namespace App\Dominio\Comun\Excepciones;

use App\Dominio\Comun\Moneda;
use InvalidArgumentException;

class MontoInvalido extends InvalidArgumentException
{
    public static function cantidad(string $cantidad, Moneda $moneda): self
    {
        return new self(sprintf(
            'No es un importe válido en %s con %d decimales: %s',
            $moneda->value,
            $moneda->decimales(),
            var_export($cantidad, true),
        ));
    }

    public static function factor(string $factor): self
    {
        return new self(sprintf(
            'El factor tiene que ser un decimal escrito, como "0.21": %s',
            var_export($factor, true),
        ));
    }

    public static function partes(int $partes): self
    {
        return new self("No se puede repartir un importe en {$partes} partes.");
    }

    /**
     * @param  list<int>  $pesos
     */
    public static function pesos(array $pesos): self
    {
        return new self(sprintf(
            'Los pesos del reparto no pueden estar vacíos ni sumar cero: [%s]',
            implode(', ', $pesos),
        ));
    }
}
