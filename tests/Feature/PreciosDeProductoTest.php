<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\Excepciones\ComprobanteInvalido;
use App\Dominio\Ventas\RenglonFacturado;
use App\Models\Inventario\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El precio y la alícuota viven en la ficha del producto.
 *
 * Tipearlos en cada factura es pedir que alguna vez salgan mal, y una
 * factura con el precio mal ya salió.
 */
class PreciosDeProductoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_renglon_toma_el_precio_y_la_alicuota_del_producto(): void
    {
        $producto = Producto::factory()->create([
            'precio_lista' => 800000000,
            'alicuota_iva' => AlicuotaIva::Veintiuno,
        ]);

        $renglon = RenglonFacturado::deProducto($producto, '2');

        $this->assertSame(800000000, $renglon->precioUnitario->centavos());
        $this->assertSame(AlicuotaIva::Veintiuno, $renglon->alicuota);
        $this->assertSame('2', $renglon->cantidad);
        $this->assertSame($producto->id, $renglon->producto->id);
        $this->assertSame($producto->nombre, $renglon->detalle);
    }

    /**
     * Se puede pisar el precio --un acuerdo con el cliente, una lista
     * vieja-- pero eso tiene que ser una decisión visible, no el estado
     * normal de las cosas.
     */
    public function test_se_puede_pisar_el_precio_de_lista(): void
    {
        $producto = Producto::factory()->create(['precio_lista' => 800000000]);

        $renglon = RenglonFacturado::deProducto(
            $producto,
            '1',
            precio: Monto::de('7500000.00', Moneda::Ars),
        );

        $this->assertSame(750000000, $renglon->precioUnitario->centavos());
    }

    /**
     * Un producto sin precio no se factura con precio cero: se avisa. Cero
     * es un precio, y una factura en cero sale sin que nadie la mire.
     */
    public function test_un_producto_sin_precio_no_se_factura_en_cero(): void
    {
        $producto = Producto::factory()->create([
            'codigo' => 'SINPRECIO',
            'precio_lista' => null,
        ]);

        $this->expectException(ComprobanteInvalido::class);
        $this->expectExceptionMessageMatches('/SINPRECIO.*precio/s');

        RenglonFacturado::deProducto($producto, '1');
    }

    public function test_el_precio_se_puede_leer_como_importe(): void
    {
        $producto = Producto::factory()->create(['precio_lista' => 800000000]);

        $this->assertSame('8.000.000,00', $producto->precio()->escrito());
    }

    public function test_un_producto_sin_precio_no_tiene_importe(): void
    {
        $producto = Producto::factory()->create(['precio_lista' => null]);

        $this->assertNull($producto->precio());
    }

    /**
     * La alícuota por omisión es la general: es la que corresponde salvo
     * excepción, y dejarla en blanco obliga a elegirla cada vez.
     */
    public function test_la_alicuota_por_omision_es_la_general(): void
    {
        $producto = Producto::factory()->create();

        $this->assertSame(AlicuotaIva::Veintiuno, $producto->alicuota_iva);
    }
}
