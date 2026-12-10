<?php

namespace App\Dominio\Tesoreria;

use App\Dominio\Comun\Monto;

/**
 * Una retención practicada al pagar.
 */
final readonly class Retencion
{
    private function __construct(
        public TipoRetencion $tipo,
        public Monto $importe,
        public ?string $certificado = null,
    ) {}

    public static function de(TipoRetencion $tipo, Monto $importe, ?string $certificado = null): self
    {
        return new self($tipo, $importe, $certificado);
    }
}
