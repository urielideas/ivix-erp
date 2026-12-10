<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;

/**
 * El libro mayor de una cuenta en un período.
 *
 * Arranca con lo que había antes del período. Sin eso, el mayor de junio
 * muestra la cuenta como si hubiera nacido el 1 de junio.
 */
final readonly class Mayor
{
    /**
     * @param  list<MovimientoDeMayor>  $movimientos
     */
    public function __construct(
        public PlanCuenta $cuenta,
        private array $movimientos,
        private Monto $saldoAnterior,
        private bool $anteriorEnDebe,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
    ) {}

    /**
     * @return list<MovimientoDeMayor>
     */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function saldoAnterior(): Monto
    {
        return $this->saldoAnterior;
    }

    public function anteriorEnDebe(): bool
    {
        return $this->anteriorEnDebe;
    }

    public function saldoFinal(): Monto
    {
        $ultimo = $this->ultimo();

        return $ultimo?->saldo ?? $this->saldoAnterior;
    }

    public function finalEnDebe(): bool
    {
        return $this->ultimo()?->saldoEnDebe ?? $this->anteriorEnDebe;
    }

    private function ultimo(): ?MovimientoDeMayor
    {
        return $this->movimientos[array_key_last($this->movimientos)] ?? null;
    }

    public function totalDebe(): Monto
    {
        return $this->sumar(true);
    }

    public function totalHaber(): Monto
    {
        return $this->sumar(false);
    }

    public function estaVacio(): bool
    {
        return $this->movimientos === [];
    }

    private function sumar(bool $alDebe): Monto
    {
        $total = Monto::cero($this->saldoAnterior->moneda());

        foreach ($this->movimientos as $movimiento) {
            $total = $total->mas($alDebe ? $movimiento->debe : $movimiento->haber);
        }

        return $total;
    }
}
