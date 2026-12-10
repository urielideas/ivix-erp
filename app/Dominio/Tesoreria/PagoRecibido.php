<?php

namespace App\Dominio\Tesoreria;

use App\Dominio\Comun\Monto;
use App\Models\Tesoreria\CuentaTesoreria;
use Carbon\CarbonImmutable;

/**
 * Una plata que entró, antes de guardarse.
 */
final readonly class PagoRecibido
{
    private function __construct(
        public CuentaTesoreria $cuenta,
        public Monto $importe,
        public MedioDePago $medio,
        public ?string $referencia = null,
        public ?CarbonImmutable $acreditacion = null,
    ) {}

    public static function de(
        CuentaTesoreria $cuenta,
        Monto $importe,
        MedioDePago $medio,
        ?string $referencia = null,
        ?CarbonImmutable $acreditacion = null,
    ): self {
        return new self($cuenta, $importe, $medio, $referencia, $acreditacion);
    }
}
