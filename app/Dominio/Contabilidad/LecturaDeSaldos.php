<?php

namespace App\Dominio\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;

/**
 * El resultado de leer el archivo de saldos: lo que se entendió y lo que no.
 *
 * Los errores vienen todos juntos y no de a uno: corregir un archivo de
 * doscientas cuentas descubriendo un problema por intento es inviable.
 */
final readonly class LecturaDeSaldos
{
    /**
     * @param  list<SaldoDeApertura>  $saldos
     * @param  list<string>  $errores
     */
    public function __construct(
        public array $saldos,
        public array $errores,
    ) {}

    public function totalDebe(): Monto
    {
        return $this->sumar(true);
    }

    public function totalHaber(): Monto
    {
        return $this->sumar(false);
    }

    /**
     * Cuánto falta para que cuadre, siempre positivo.
     */
    public function diferencia(): Monto
    {
        $debe = $this->totalDebe();
        $haber = $this->totalHaber();

        return $debe->centavos() >= $haber->centavos()
            ? $debe->menos($haber)
            : $haber->menos($debe);
    }

    public function cuadra(): bool
    {
        return $this->errores === []
            && $this->saldos !== []
            && $this->totalDebe()->igual($this->totalHaber());
    }

    public function sirve(): bool
    {
        return $this->errores === [] && $this->saldos !== [];
    }

    private function sumar(bool $alDebe): Monto
    {
        $total = Monto::cero(Moneda::Ars);

        foreach ($this->saldos as $saldo) {
            if ($saldo->alDebe === $alDebe) {
                $total = $total->mas($saldo->monto);
            }
        }

        return $total;
    }
}
