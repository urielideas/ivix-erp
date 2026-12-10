<?php

namespace Tests\Unit;

use App\Dominio\Comun\Excepciones\MontoInvalido;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\RenglonFacturado;
use App\Dominio\Ventas\Totales;
use PHPUnit\Framework\TestCase;

/**
 * El cálculo del IVA de un comprobante.
 *
 * Es donde se pierde o se inventa plata en silencio: un centavo de
 * diferencia y ARCA rechaza el comprobante.
 */
class CalculoDeIvaTest extends TestCase
{
    public function test_un_renglon_simple(): void
    {
        $totales = $this->totales([
            $this->renglon('1', '100000.00', AlicuotaIva::Veintiuno),
        ]);

        $this->assertSame(10000000, $totales->neto()->centavos());
        $this->assertSame(2100000, $totales->iva()->centavos());
        $this->assertSame(12100000, $totales->total()->centavos());
    }

    public function test_la_cantidad_multiplica(): void
    {
        $totales = $this->totales([
            $this->renglon('4', '100000.00', AlicuotaIva::Veintiuno),
        ]);

        $this->assertSame(40000000, $totales->neto()->centavos());
        $this->assertSame(8400000, $totales->iva()->centavos());
    }

    /**
     * La regla que importa: el IVA se calcula sobre el neto acumulado de
     * cada alícuota, no renglón por renglón.
     *
     * Redondeando en cada renglón y sumando, el total da distinto, y esa
     * diferencia es la que rechaza ARCA.
     */
    public function test_el_iva_se_calcula_sobre_el_neto_de_cada_alicuota_y_no_por_renglon(): void
    {
        // Tres renglones de tres centavos. El 21% de cada uno es 0,63 de
        // centavo, que redondeado da uno: por renglón saldrían tres. Sobre
        // el neto acumulado, 0,09 × 21% = 1,89 → dos. Son números elegidos
        // justamente porque las dos formas dan distinto; si dieran igual,
        // esta prueba no probaría nada.
        $totales = $this->totales([
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
        ]);

        $this->assertSame(9, $totales->neto()->centavos());
        $this->assertSame(2, $totales->iva()->centavos(), 'Renglón por renglón darían 3.');
        $this->assertSame(11, $totales->total()->centavos());
    }

    /**
     * Cada alícuota se acumula y se redondea por separado: así es como se
     * discrimina en el comprobante y como lo espera ARCA.
     */
    public function test_separa_el_iva_por_alicuota(): void
    {
        $totales = $this->totales([
            $this->renglon('1', '100000.00', AlicuotaIva::Veintiuno),
            $this->renglon('1', '50000.00', AlicuotaIva::DiezYMedio),
            $this->renglon('1', '30000.00', AlicuotaIva::Cero),
        ]);

        $porAlicuota = $totales->porAlicuota();

        $this->assertSame(2100000, $porAlicuota[AlicuotaIva::Veintiuno->value]['iva']->centavos());
        $this->assertSame(525000, $porAlicuota[AlicuotaIva::DiezYMedio->value]['iva']->centavos());
        $this->assertSame(0, $porAlicuota[AlicuotaIva::Cero->value]['iva']->centavos());

        $this->assertSame(18000000, $totales->neto()->centavos());
        $this->assertSame(2625000, $totales->iva()->centavos());
        $this->assertSame(20625000, $totales->total()->centavos());
    }

    /**
     * El total es siempre la suma de sus partes. Si no lo fuera, el
     * comprobante diría una cosa y el asiento otra.
     */
    public function test_el_total_es_la_suma_del_neto_y_del_iva(): void
    {
        $totales = $this->totales([
            $this->renglon('3', '12345.67', AlicuotaIva::Veintiuno),
            $this->renglon('7', '891.23', AlicuotaIva::DiezYMedio),
            $this->renglon('1', '45678.90', AlicuotaIva::Veintisiete),
        ]);

        $this->assertSame(
            $totales->neto()->mas($totales->iva())->centavos(),
            $totales->total()->centavos(),
        );
    }

    /**
     * Y la suma de las alícuotas es el total de IVA, sin que se escape un
     * centavo en el medio.
     */
    public function test_las_alicuotas_suman_el_iva_total(): void
    {
        $totales = $this->totales([
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
            $this->renglon('1', '0.03', AlicuotaIva::Veintiuno),
            $this->renglon('1', '0.07', AlicuotaIva::DiezYMedio),
            $this->renglon('1', '0.07', AlicuotaIva::DiezYMedio),
        ]);

        $sumaIva = 0;
        $sumaNeto = 0;

        foreach ($totales->porAlicuota() as $fila) {
            $sumaIva += $fila['iva']->centavos();
            $sumaNeto += $fila['neto']->centavos();
        }

        $this->assertSame($totales->iva()->centavos(), $sumaIva);
        $this->assertSame($totales->neto()->centavos(), $sumaNeto);
    }

    public function test_un_descuento_baja_el_neto_del_renglon(): void
    {
        $totales = $this->totales([
            $this->renglon('1', '100000.00', AlicuotaIva::Veintiuno, descuento: '10'),
        ]);

        $this->assertSame(9000000, $totales->neto()->centavos());
        $this->assertSame(1890000, $totales->iva()->centavos());
    }

    public function test_sin_renglones_todo_da_cero(): void
    {
        $totales = $this->totales([]);

        $this->assertTrue($totales->neto()->esCero());
        $this->assertTrue($totales->iva()->esCero());
        $this->assertTrue($totales->total()->esCero());
        $this->assertSame([], $totales->porAlicuota());
    }

    /**
     * El neto de un renglón es cantidad por precio, redondeado una vez. Que
     * esté acá y no repartido por el código es lo que hace que no haya dos
     * formas de calcularlo.
     *
     * Las cantidades pueden ser fraccionarias --dos metros y medio de
     * manguera-- pero el precio es un importe, con los decimales de su
     * moneda y ni uno más.
     */
    public function test_el_neto_del_renglon_se_redondea_una_sola_vez(): void
    {
        // 2,5 × 0,03 = 0,075 → medio centavo justo, que se redonda al par.
        $this->assertSame(8, $this->renglon('2.5', '0.03', AlicuotaIva::Veintiuno)->neto()->centavos());

        // 2,5 × 0,05 = 0,125 → también medio, y el par de abajo es el 12.
        $this->assertSame(12, $this->renglon('2.5', '0.05', AlicuotaIva::Veintiuno)->neto()->centavos());
    }

    /**
     * Un precio con más decimales que su moneda no es un importe: dejarlo
     * entrar es arrastrar una fracción de centavo que después aparece como
     * una diferencia que nadie explica.
     */
    public function test_no_acepta_un_precio_con_mas_decimales_que_la_moneda(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('0.333', Moneda::Ars);
    }

    /**
     * @param  list<RenglonFacturado>  $renglones
     */
    private function totales(array $renglones): Totales
    {
        return Totales::de($renglones, Moneda::Ars);
    }

    private function renglon(
        string $cantidad,
        string $precio,
        AlicuotaIva $alicuota,
        string $descuento = '0',
    ): RenglonFacturado {
        return new RenglonFacturado(
            cantidad: $cantidad,
            precioUnitario: Monto::de($precio, Moneda::Ars),
            alicuota: $alicuota,
            descuentoPorciento: $descuento,
        );
    }
}
