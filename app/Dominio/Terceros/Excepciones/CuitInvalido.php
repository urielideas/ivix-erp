<?php

namespace App\Dominio\Terceros\Excepciones;

use InvalidArgumentException;

class CuitInvalido extends InvalidArgumentException
{
    public static function formato(string $cuit): self
    {
        return new self(
            "El CUIT «{$cuit}» no tiene once dígitos.",
        );
    }

    public static function prefijo(string $cuit, string $prefijo): self
    {
        return new self(
            "El CUIT «{$cuit}» empieza con {$prefijo}, que no es un prefijo que ARCA asigne.",
        );
    }

    public static function verificador(string $cuit): self
    {
        return new self(
            "El CUIT «{$cuit}» tiene mal el dígito verificador: está mal tipeado.",
        );
    }

    public static function inasignable(string $cuit): self
    {
        return new self(
            "El CUIT «{$cuit}» no existe: para ese número y ese prefijo no hay ".
            'dígito verificador posible.',
        );
    }
}
