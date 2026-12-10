<?php

namespace App\Dominio\Ventas;

use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;
use App\Dominio\Ventas\Excepciones\ComprobanteInvalido;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;

/**
 * Un renglón de un comprobante, antes de guardarse.
 *
 * El neto se calcula acá y en ningún otro lado: si la cuenta estuviera
 * repartida habría dos formas de hacerla y alguna vez darían distinto.
 */
final readonly class RenglonFacturado
{
    public function __construct(
        public string $cantidad,
        public Monto $precioUnitario,
        public AlicuotaIva $alicuota,
        public string $descuentoPorciento = '0',
        public ?Producto $producto = null,
        public ?Serie $serie = null,
        public ?string $detalle = null,
    ) {}

    /**
     * Arma el renglón desde la ficha del producto.
     *
     * El precio y la alícuota salen de ahí, no de lo que alguien escriba en
     * la factura. Se puede pisar el precio --un acuerdo con el cliente, una
     * lista vieja-- pero eso es una decisión visible, no el estado normal
     * de las cosas.
     *
     * @throws ComprobanteInvalido
     */
    public static function deProducto(
        Producto $producto,
        string $cantidad = '1',
        ?Monto $precio = null,
        ?AlicuotaIva $alicuota = null,
        string $descuentoPorciento = '0',
        ?Serie $serie = null,
        ?string $detalle = null,
    ): self {
        // Cero es un precio, y una factura en cero sale sin que nadie la
        // mire: antes de eso, avisar.
        $precio ??= $producto->precio() ?? throw ComprobanteInvalido::sinPrecio($producto);

        return new self(
            cantidad: $cantidad,
            precioUnitario: $precio,
            alicuota: $alicuota ?? $producto->alicuota_iva,
            descuentoPorciento: $descuentoPorciento,
            producto: $producto,
            serie: $serie,
            detalle: $detalle ?? $producto->nombre,
        );
    }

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
}
