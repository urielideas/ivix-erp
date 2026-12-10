<?php

namespace App\Dominio\Compras;

use App\Dominio\Comun\Monto;

final readonly class Percepcion
{
    private function __construct(
        public TipoPercepcion $tipo,
        public Monto $importe,
    ) {}

    public static function de(TipoPercepcion $tipo, Monto $importe): self
    {
        return new self($tipo, $importe);
    }
}
