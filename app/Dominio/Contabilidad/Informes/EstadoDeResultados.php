<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use Carbon\CarbonImmutable;

/**
 * Cómo le fue a la empresa en un período.
 */
final readonly class EstadoDeResultados
{
    /**
     * @param  list<RenglonDeEstado>  $ingresos
     * @param  list<RenglonDeEstado>  $gastos
     */
    public function __construct(
        private array $ingresos,
        private array $gastos,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
        private Monto $cero,
    ) {}

    /** @return list<RenglonDeEstado> */
    public function renglonesDeIngresos(): array
    {
        return $this->ingresos;
    }

    /** @return list<RenglonDeEstado> */
    public function renglonesDeGastos(): array
    {
        return $this->gastos;
    }

    public function ingresos(): Monto
    {
        return $this->sumar($this->ingresos);
    }

    public function gastos(): Monto
    {
        return $this->sumar($this->gastos);
    }

    public function resultado(): Monto
    {
        return $this->ingresos()->menos($this->gastos());
    }

    /**
     * Perder plata tiene que verse como pérdida, no como un número menos.
     */
    public function esGanancia(): bool
    {
        return $this->resultado()->esPositivo();
    }

    public function esPerdida(): bool
    {
        return $this->resultado()->esNegativo();
    }

    public function estaVacio(): bool
    {
        return $this->ingresos === [] && $this->gastos === [];
    }

    /**
     * Cuánto de cada peso vendido queda como ganancia.
     *
     * Devuelve null cuando no hubo ventas: dividir por cero no es cero por
     * ciento, es una pregunta sin respuesta.
     */
    public function margenPorciento(): ?float
    {
        if ($this->ingresos()->esCero()) {
            return null;
        }

        return round(
            $this->resultado()->centavos() / $this->ingresos()->centavos() * 100,
            2,
        );
    }

    /**
     * @param  list<RenglonDeEstado>  $renglones
     */
    private function sumar(array $renglones): Monto
    {
        $total = $this->cero;

        foreach ($renglones as $renglon) {
            $total = $total->mas($renglon->importe);
        }

        return $total;
    }
}
