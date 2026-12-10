<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use Carbon\CarbonImmutable;

/**
 * La posición de IVA de un período.
 *
 * Débito menos crédito menos lo que ya se pagó por retenciones y
 * percepciones sufridas. Si da negativo no hay nada que depositar: queda
 * a favor para el mes que viene.
 */
final readonly class PosicionDeIva
{
    public function __construct(
        private Monto $debito,
        private Monto $credito,
        private Monto $sufrido,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
    ) {}

    public function debito(): Monto
    {
        return $this->debito;
    }

    public function credito(): Monto
    {
        return $this->credito;
    }

    /**
     * Retenciones y percepciones de IVA que le hicieron a IVIX.
     */
    public function sufrido(): Monto
    {
        return $this->sufrido;
    }

    /**
     * Lo que hay que depositar. Cero si quedó a favor.
     */
    public function aPagar(): Monto
    {
        $neto = $this->neto();

        return $neto > 0
            ? Monto::centavosDe($neto, $this->debito->moneda())
            : Monto::cero($this->debito->moneda());
    }

    /**
     * Lo que queda a favor para el período siguiente.
     */
    public function saldoAFavor(): Monto
    {
        $neto = $this->neto();

        return $neto < 0
            ? Monto::centavosDe(-$neto, $this->debito->moneda())
            : Monto::cero($this->debito->moneda());
    }

    public function esSaldoAFavor(): bool
    {
        return $this->neto() < 0;
    }

    private function neto(): int
    {
        return $this->debito->centavos()
            - $this->credito->centavos()
            - $this->sufrido->centavos();
    }
}
