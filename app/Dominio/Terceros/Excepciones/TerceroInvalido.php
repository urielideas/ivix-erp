<?php

namespace App\Dominio\Terceros\Excepciones;

use App\Dominio\Terceros\CondicionIva;
use DomainException;

class TerceroInvalido extends DomainException
{
    public static function sinRoles(): self
    {
        return new self(
            'Un tercero tiene que ser por lo menos una cosa: cliente, proveedor, '.
            'empleado o transportista.',
        );
    }

    public static function rolRepetido(string $rol): self
    {
        return new self("El rol «{$rol}» está dos veces en el mismo alta.");
    }

    public static function sinRazonSocial(): self
    {
        return new self('Un tercero no puede quedar sin razón social.');
    }

    public static function exigeCuit(CondicionIva $condicion): self
    {
        return new self(
            "Un {$condicion->etiqueta()} está inscripto en ARCA: no se le puede ".
            'dar de alta sin CUIT, porque no se le podría facturar.',
        );
    }

    public static function documentoRepetido(string $documento, string $codigo): self
    {
        return new self(
            "El documento {$documento} ya es del tercero {$codigo}. Dos fichas del ".
            'mismo documento son dos cuentas corrientes que después no cierran: '.
            'agregale el rol que falta a la ficha que ya existe.',
        );
    }

    public static function iibbSinNumero(): self
    {
        return new self(
            'Falta el número de Ingresos Brutos: sin él no se puede calcular la '.
            'percepción ni declarar la jurisdicción.',
        );
    }

    public static function diasPago(int $dias): self
    {
        return new self("Los días de pago no pueden ser {$dias}.");
    }
}
