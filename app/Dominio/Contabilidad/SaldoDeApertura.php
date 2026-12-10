<?php

namespace App\Dominio\Contabilidad;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;

/**
 * El saldo de una cuenta al empezar el ejercicio.
 *
 * Deudor o acreedor, nunca las dos cosas ni un importe con signo: un saldo
 * negativo al debe es el mismo que uno positivo al haber, y permitir las dos
 * formas de escribirlo es garantizar que alguien las mezcle.
 */
final readonly class SaldoDeApertura
{
    private function __construct(
        public PlanCuenta $cuenta,
        public Monto $monto,
        public bool $alDebe,
    ) {}

    public static function deudor(PlanCuenta $cuenta, Monto $monto): self
    {
        return new self($cuenta, $monto, true);
    }

    public static function acreedor(PlanCuenta $cuenta, Monto $monto): self
    {
        return new self($cuenta, $monto, false);
    }

    public function comoRenglon(): RenglonPedido
    {
        return $this->alDebe
            ? RenglonPedido::debeDe($this->cuenta, $this->monto)
            : RenglonPedido::haberDe($this->cuenta, $this->monto);
    }
}
