<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use Carbon\CarbonImmutable;

/**
 * Qué tiene y qué debe la empresa a una fecha.
 */
final readonly class SituacionPatrimonial
{
    /**
     * @param  list<RenglonDeEstado>  $activo
     * @param  list<RenglonDeEstado>  $pasivo
     * @param  list<RenglonDeEstado>  $patrimonio
     */
    public function __construct(
        private array $activo,
        private array $pasivo,
        private array $patrimonio,
        private Monto $resultadoDelEjercicio,
        public CarbonImmutable $alDia,
        private Monto $cero,
    ) {}

    /** @return list<RenglonDeEstado> */
    public function renglonesDeActivo(): array
    {
        return $this->activo;
    }

    /** @return list<RenglonDeEstado> */
    public function renglonesDePasivo(): array
    {
        return $this->pasivo;
    }

    /** @return list<RenglonDeEstado> */
    public function renglonesDePatrimonio(): array
    {
        return $this->patrimonio;
    }

    public function activo(): Monto
    {
        return $this->sumar($this->activo);
    }

    public function pasivo(): Monto
    {
        return $this->sumar($this->pasivo);
    }

    /**
     * El resultado del período, que todavía no se refundió.
     */
    public function resultadoDelEjercicio(): Monto
    {
        return $this->resultadoDelEjercicio;
    }

    /**
     * El patrimonio neto incluye el resultado del ejercicio.
     *
     * Sin eso el activo no cierra con pasivo más patrimonio, y el estado
     * queda inservible justo cuando más se usa: antes del cierre.
     */
    public function patrimonioNeto(): Monto
    {
        return $this->sumar($this->patrimonio)->mas($this->resultadoDelEjercicio);
    }

    /**
     * La igualdad que tiene que dar siempre.
     */
    public function cuadra(): bool
    {
        return $this->activo()->igual($this->pasivo()->mas($this->patrimonioNeto()));
    }

    public function diferencia(): Monto
    {
        return $this->activo()->menos($this->pasivo()->mas($this->patrimonioNeto()));
    }

    /**
     * Lo que queda para los dueños si se vendiera todo y se pagara todo.
     */
    public function patrimonioEsNegativo(): bool
    {
        return $this->patrimonioNeto()->esNegativo();
    }

    /**
     * El activo agrupado por rubro, como se presenta el estado.
     *
     * @return array<string, Monto>
     */
    public function rubrosDeActivo(): array
    {
        return $this->agrupar($this->activo);
    }

    /** @return array<string, Monto> */
    public function rubrosDePasivo(): array
    {
        return $this->agrupar($this->pasivo);
    }

    /** @return array<string, Monto> */
    public function rubrosDePatrimonio(): array
    {
        return $this->agrupar($this->patrimonio);
    }

    /**
     * @param  list<RenglonDeEstado>  $renglones
     * @return array<string, Monto>
     */
    private function agrupar(array $renglones): array
    {
        $rubros = [];

        foreach ($renglones as $renglon) {
            $rubro = $renglon->rubro();

            $rubros[$rubro] = isset($rubros[$rubro])
                ? $rubros[$rubro]->mas($renglon->importe)
                : $renglon->importe;
        }

        ksort($rubros);

        return $rubros;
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
