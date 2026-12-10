<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use Carbon\CarbonImmutable;

/**
 * El balance de sumas y saldos de un período.
 *
 * Tiene que cuadrar dos veces: las sumas entre sí y los saldos entre sí.
 * Lo segundo no se sigue de lo primero, porque depende de restar bien
 * cuenta por cuenta.
 */
final readonly class Balance
{
    /**
     * @param  list<RenglonDeBalance>  $renglones
     */
    public function __construct(
        private array $renglones,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
        private Moneda $moneda = Moneda::Ars,
    ) {}

    /**
     * @return list<RenglonDeBalance>
     */
    public function renglones(): array
    {
        return $this->renglones;
    }

    public function de(string $codigo): ?RenglonDeBalance
    {
        foreach ($this->renglones as $renglon) {
            if ($renglon->cuenta->codigo === $codigo) {
                return $renglon;
            }
        }

        return null;
    }

    public function totalDebe(): Monto
    {
        return $this->sumar(fn (RenglonDeBalance $r): Monto => $r->debe);
    }

    public function totalHaber(): Monto
    {
        return $this->sumar(fn (RenglonDeBalance $r): Monto => $r->haber);
    }

    public function totalDeudor(): Monto
    {
        return $this->sumar(fn (RenglonDeBalance $r): Monto => $r->saldoDeudor());
    }

    public function totalAcreedor(): Monto
    {
        return $this->sumar(fn (RenglonDeBalance $r): Monto => $r->saldoAcreedor());
    }

    public function cuadra(): bool
    {
        return $this->totalDebe()->igual($this->totalHaber())
            && $this->totalDeudor()->igual($this->totalAcreedor());
    }

    /**
     * Cuánto falta para que cuadren los saldos, siempre positivo.
     */
    public function diferencia(): Monto
    {
        $deudor = $this->totalDeudor();
        $acreedor = $this->totalAcreedor();

        return $deudor->centavos() >= $acreedor->centavos()
            ? $deudor->menos($acreedor)
            : $acreedor->menos($deudor);
    }

    public function estaVacio(): bool
    {
        return $this->renglones === [];
    }

    /**
     * @param  callable(RenglonDeBalance): Monto  $que
     */
    private function sumar(callable $que): Monto
    {
        $total = Monto::cero($this->moneda);

        foreach ($this->renglones as $renglon) {
            $total = $total->mas($que($renglon));
        }

        return $total;
    }
}
