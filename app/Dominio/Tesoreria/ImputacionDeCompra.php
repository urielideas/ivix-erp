<?php

namespace App\Dominio\Tesoreria;

use App\Dominio\Comun\Monto;
use App\Models\Compras\FacturaCompra;

/**
 * Cuánto de lo que se pagó cancela qué factura de compra.
 */
final readonly class ImputacionDeCompra
{
    private function __construct(
        public FacturaCompra $factura,
        public Monto $importe,
    ) {}

    public static function de(FacturaCompra $factura, Monto $importe): self
    {
        return new self($factura, $importe);
    }

    /**
     * Cancela todo lo que la factura todavía debe.
     */
    public static function total(FacturaCompra $factura): self
    {
        return new self($factura, $factura->saldo());
    }
}
