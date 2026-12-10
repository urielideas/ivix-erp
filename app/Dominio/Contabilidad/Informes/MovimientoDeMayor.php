<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\Asiento;

/**
 * Un movimiento del libro mayor, con el saldo ya corrido.
 *
 * El saldo viene calculado y no se deriva acá: quien lee el mayor sigue
 * la columna hacia abajo, no rehace la cuenta.
 */
final readonly class MovimientoDeMayor
{
    public function __construct(
        public Asiento $asiento,
        public Monto $debe,
        public Monto $haber,
        public Monto $saldo,
        public bool $saldoEnDebe,
        public ?string $detalle = null,
    ) {}

    public function escrito(): string
    {
        return $this->saldo->escrito().' '.($this->saldoEnDebe ? 'D' : 'A');
    }
}
