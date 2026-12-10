<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;

/**
 * Una línea de un estado contable: la cuenta y lo que suma.
 *
 * A diferencia del balance de sumas y saldos, acá no van debe y haber por
 * separado: un estado contable muestra importes, no movimientos.
 */
final readonly class RenglonDeEstado
{
    public function __construct(
        public PlanCuenta $cuenta,
        public Monto $importe,
    ) {}

    /**
     * El rubro al que pertenece: los dos primeros niveles del código.
     *
     * «1.1.04.001 Robots para la venta» pertenece a «1.1 Activo corriente».
     * Es lo que permite presentar el estado agrupado como se presenta.
     */
    public function rubro(): string
    {
        $partes = explode('.', $this->cuenta->codigo);

        return implode('.', array_slice($partes, 0, 2));
    }
}
