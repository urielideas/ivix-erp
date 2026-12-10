<?php

namespace App\Dominio\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;

/**
 * Un renglón tal como lo pide quien arma el asiento, antes de guardarse.
 *
 * Existe para que no se pueda pedir un renglón imposible: el constructor es
 * privado y las dos puertas de entrada son `debe()` y `haber()`, así que un
 * renglón nunca tiene importe en los dos lados.
 */
final class RenglonPedido
{
    private function __construct(
        public readonly PlanCuenta $cuenta,
        public readonly Monto $importe,
        public readonly bool $alDebe,
        public readonly ?string $detalle = null,
        public readonly ?Monto $importeOrigen = null,
        public readonly ?string $cotizacion = null,
    ) {}

    public static function debe(
        PlanCuenta $cuenta,
        string $importe,
        Moneda $moneda = Moneda::Ars,
        ?string $detalle = null,
    ): self {
        return new self($cuenta, Monto::de($importe, $moneda), true, $detalle);
    }

    public static function haber(
        PlanCuenta $cuenta,
        string $importe,
        Moneda $moneda = Moneda::Ars,
        ?string $detalle = null,
    ): self {
        return new self($cuenta, Monto::de($importe, $moneda), false, $detalle);
    }

    /**
     * Las mismas puertas, cuando el importe ya viene como Monto.
     *
     * Existen para no tener que convertir un Monto a texto y volver a
     * parsearlo, que es una ida y vuelta donde se pierde precisión por nada.
     */
    public static function debeDe(PlanCuenta $cuenta, Monto $importe, ?string $detalle = null): self
    {
        return new self($cuenta, $importe, true, $detalle);
    }

    public static function haberDe(PlanCuenta $cuenta, Monto $importe, ?string $detalle = null): self
    {
        return new self($cuenta, $importe, false, $detalle);
    }

    /**
     * Deja anotado el importe en la moneda del hecho original y la cotización
     * usada, sin lo cual la diferencia de cambio no se puede reconstruir.
     */
    public function enMonedaOrigen(Monto $importeOrigen, string $cotizacion): self
    {
        return new self(
            $this->cuenta,
            $this->importe,
            $this->alDebe,
            $this->detalle,
            $importeOrigen,
            $cotizacion,
        );
    }

    public function conDetalle(string $detalle): self
    {
        return new self(
            $this->cuenta,
            $this->importe,
            $this->alDebe,
            $detalle,
            $this->importeOrigen,
            $this->cotizacion,
        );
    }
}
