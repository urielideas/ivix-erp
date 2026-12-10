<?php

namespace App\Dominio\Tesoreria;

use App\Dominio\Comun\Monto;
use App\Models\Ventas\Comprobante;

/**
 * Cuánto de lo que entró se aplica a qué comprobante.
 */
final readonly class Imputacion
{
    private function __construct(
        public Comprobante $comprobante,
        public Monto $importe,
    ) {}

    public static function de(Comprobante $comprobante, Monto $importe): self
    {
        return new self($comprobante, $importe);
    }

    /**
     * Aplica todo lo que el comprobante todavía debe.
     */
    public static function total(Comprobante $comprobante): self
    {
        return new self($comprobante, $comprobante->saldo());
    }
}
