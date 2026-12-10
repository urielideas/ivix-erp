<?php

namespace App\Dominio\Compras;

use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;

/**
 * Un renglón de una factura de proveedor.
 */
final readonly class RenglonComprado
{
    public function __construct(
        public string $cantidad,
        public Monto $precioUnitario,
        public AlicuotaIva $alicuota,
        public ?Producto $producto = null,
        public ?PlanCuenta $cuenta = null,
        public ?string $detalle = null,
        public string $descuentoPorciento = '0',
    ) {}

    /**
     * Cantidad por precio, menos el descuento, redondeado una sola vez.
     */
    public function neto(): Monto
    {
        $bruto = $this->precioUnitario->por($this->cantidad, Redondeo::AlPar);

        if ($this->descuentoPorciento === '0' || $this->descuentoPorciento === '') {
            return $bruto;
        }

        $factor = bcdiv(bcsub('100', $this->descuentoPorciento, 4), '100', 6);

        return $bruto->por($factor, Redondeo::AlPar);
    }

    /**
     * Dónde se imputa.
     *
     * Lo que se compra para revender va al stock; lo demás, a su cuenta de
     * gasto. Son cosas distintas: una queda en el activo hasta que se
     * vende, la otra pega en el resultado ahora.
     */
    public function cuentaImputable(): ?PlanCuenta
    {
        if ($this->cuenta !== null) {
            return $this->cuenta;
        }

        return $this->producto?->cuentaStock ?? $this->producto?->cuentaCosto;
    }

    public function comoSeLlama(): string
    {
        return $this->detalle
            ?? $this->producto?->nombre
            ?? $this->cuenta?->nombre
            ?? 'Sin detalle';
    }
}
