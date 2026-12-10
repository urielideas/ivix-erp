<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;

/**
 * Una cuenta en el balance de sumas y saldos.
 *
 * Guarda las dos sumas y deriva el saldo. El lado del saldo sale de los
 * números, no del tipo de cuenta: un banco girado en descubierto tiene
 * saldo acreedor aunque sea activo, y pretender lo contrario descuadra el
 * balance entero.
 */
final readonly class RenglonDeBalance
{
    public function __construct(
        public PlanCuenta $cuenta,
        public Monto $debe,
        public Monto $haber,
    ) {}

    /**
     * La diferencia, siempre positiva.
     */
    public function saldo(): Monto
    {
        return $this->esDeudor()
            ? $this->debe->menos($this->haber)
            : $this->haber->menos($this->debe);
    }

    public function esDeudor(): bool
    {
        return $this->debe->centavos() >= $this->haber->centavos();
    }

    public function saldoDeudor(): Monto
    {
        return $this->esDeudor() ? $this->saldo() : Monto::cero($this->debe->moneda());
    }

    public function saldoAcreedor(): Monto
    {
        return $this->esDeudor() ? Monto::cero($this->debe->moneda()) : $this->saldo();
    }
}
