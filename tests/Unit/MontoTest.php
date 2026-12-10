<?php

namespace Tests\Unit;

use App\Dominio\Comun\Excepciones\MonedasDistintas;
use App\Dominio\Comun\Excepciones\MontoInvalido;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;
use PHPUnit\Framework\TestCase;

class MontoTest extends TestCase
{
    public function test_se_construye_desde_un_decimal_escrito(): void
    {
        $monto = Monto::de('1234.56', Moneda::Ars);

        $this->assertSame(123456, $monto->centavos());
    }

    public function test_acepta_menos_decimales_que_los_de_la_moneda(): void
    {
        $this->assertSame(123450, Monto::de('1234.5', Moneda::Ars)->centavos());
        $this->assertSame(123400, Monto::de('1234', Moneda::Ars)->centavos());
    }

    public function test_conserva_el_signo_negativo(): void
    {
        $this->assertSame(-123456, Monto::de('-1234.56', Moneda::Ars)->centavos());
    }

    /**
     * Truncar en silencio es la forma más barata de perder plata: el importe
     * entra mal y nadie se entera hasta el balance.
     */
    public function test_rechaza_mas_decimales_que_los_de_la_moneda(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('1234.567', Moneda::Ars);
    }

    public function test_rechaza_lo_que_no_es_un_numero(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('mil pesos', Moneda::Ars);
    }

    public function test_rechaza_la_cadena_vacia(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('', Moneda::Ars);
    }

    public function test_suma_y_resta_en_centavos_exactos(): void
    {
        $diez = Monto::de('0.10', Moneda::Ars);
        $veinte = Monto::de('0.20', Moneda::Ars);

        // La cuenta que en coma flotante da 0.30000000000000004.
        $this->assertSame(30, $diez->mas($veinte)->centavos());
        $this->assertSame(-10, $diez->menos($veinte)->centavos());
    }

    public function test_no_mezcla_monedas_al_sumar(): void
    {
        $this->expectException(MonedasDistintas::class);

        Monto::de('100.00', Moneda::Ars)->mas(Monto::de('100.00', Moneda::Usd));
    }

    public function test_no_mezcla_monedas_al_restar(): void
    {
        $this->expectException(MonedasDistintas::class);

        Monto::de('100.00', Moneda::Ars)->menos(Monto::de('100.00', Moneda::Usd));
    }

    public function test_es_inmutable(): void
    {
        $original = Monto::de('100.00', Moneda::Ars);
        $original->mas(Monto::de('50.00', Moneda::Ars));

        $this->assertSame(10000, $original->centavos());
    }

    public function test_informa_signo_y_cero(): void
    {
        $this->assertTrue(Monto::de('0', Moneda::Ars)->esCero());
        $this->assertTrue(Monto::de('-0.01', Moneda::Ars)->esNegativo());
        $this->assertTrue(Monto::de('0.01', Moneda::Ars)->esPositivo());
        $this->assertFalse(Monto::de('0', Moneda::Ars)->esPositivo());
        $this->assertFalse(Monto::de('0', Moneda::Ars)->esNegativo());
    }

    public function test_compara_por_valor_y_moneda(): void
    {
        $cien = Monto::de('100.00', Moneda::Ars);

        $this->assertTrue($cien->igual(Monto::de('100.00', Moneda::Ars)));
        $this->assertFalse($cien->igual(Monto::de('100.01', Moneda::Ars)));
        $this->assertFalse($cien->igual(Monto::de('100.00', Moneda::Usd)));
    }

    public function test_niega(): void
    {
        $this->assertSame(-10000, Monto::de('100.00', Moneda::Ars)->negado()->centavos());
        $this->assertSame(10000, Monto::de('-100.00', Moneda::Ars)->negado()->centavos());
    }

    public function test_multiplica_por_un_factor_decimal(): void
    {
        $cien = Monto::de('100.00', Moneda::Ars);

        $this->assertSame(2100, $cien->por('0.21')->centavos());
        $this->assertSame(0, $cien->por('0')->centavos());
    }

    public function test_redondea_el_medio_centavo_alejandose_del_cero(): void
    {
        // 0,05 × 0,5 = 0,025: medio centavo justo, el caso que define la regla.
        $this->assertSame(3, Monto::de('0.05', Moneda::Ars)->por('0.5')->centavos());
        $this->assertSame(-3, Monto::de('-0.05', Moneda::Ars)->por('0.5')->centavos());
    }

    public function test_tambien_puede_redondear_al_par(): void
    {
        $this->assertSame(2, Monto::de('0.05', Moneda::Ars)->por('0.5', Redondeo::AlPar)->centavos());
        $this->assertSame(4, Monto::de('0.07', Moneda::Ars)->por('0.5', Redondeo::AlPar)->centavos());
    }

    public function test_rechaza_un_factor_que_no_es_numero(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('100.00', Moneda::Ars)->por('la mitad');
    }

    /**
     * Repartir mal es como se pierde un centavo por renglón en una factura
     * de veinte renglones. Las partes tienen que sumar el total, exacto.
     */
    public function test_reparte_en_partes_iguales_sin_perder_un_centavo(): void
    {
        $total = Monto::de('100.00', Moneda::Ars);

        $partes = $total->repartir(3);

        $this->assertSame([3334, 3333, 3333], array_map(
            static fn (Monto $parte): int => $parte->centavos(),
            $partes,
        ));
        $this->assertTrue($this->sumar($partes, Moneda::Ars)->igual($total));
    }

    public function test_reparte_en_proporciones_sin_perder_un_centavo(): void
    {
        $total = Monto::de('100.00', Moneda::Ars);

        $partes = $total->repartirEn([1, 1, 1]);

        $this->assertTrue($this->sumar($partes, Moneda::Ars)->igual($total));
        $this->assertSame([3334, 3333, 3333], array_map(
            static fn (Monto $parte): int => $parte->centavos(),
            $partes,
        ));
    }

    public function test_reparte_proporcional_a_pesos_distintos(): void
    {
        $total = Monto::de('10.00', Moneda::Ars);

        $partes = $total->repartirEn([700, 300]);

        $this->assertSame([700, 300], array_map(
            static fn (Monto $parte): int => $parte->centavos(),
            $partes,
        ));
        $this->assertTrue($this->sumar($partes, Moneda::Ars)->igual($total));
    }

    public function test_no_reparte_en_cero_partes(): void
    {
        $this->expectException(MontoInvalido::class);

        Monto::de('100.00', Moneda::Ars)->repartir(0);
    }

    public function test_se_escribe_con_separador_de_miles_y_coma_decimal(): void
    {
        $this->assertSame('1.234,56', Monto::de('1234.56', Moneda::Ars)->escrito());
        $this->assertSame('0,05', Monto::de('0.05', Moneda::Ars)->escrito());
        $this->assertSame('-1.234,56', Monto::de('-1234.56', Moneda::Ars)->escrito());
        $this->assertSame('0,00', Monto::cero(Moneda::Ars)->escrito());
    }

    /**
     * Sin dividir por 100: un importe grande dividido en coma flotante pierde
     * el ultimo centavo, y es justo el que se mira en una conciliacion.
     */
    public function test_se_escribe_exacto_en_importes_grandes(): void
    {
        $este = Monto::centavosDe(999999999999999, Moneda::Ars);

        $this->assertSame('9.999.999.999.999,99', $este->escrito());
    }

    public function test_se_escribe_con_la_moneda_adelante(): void
    {
        $this->assertSame('ARS 1.234,56', Monto::de('1234.56', Moneda::Ars)->conMoneda());
        $this->assertSame('USD 1.234,56', Monto::de('1234.56', Moneda::Usd)->conMoneda());
    }

    /**
     * @param  list<Monto>  $partes
     */
    private function sumar(array $partes, Moneda $moneda): Monto
    {
        return array_reduce(
            $partes,
            static fn (Monto $acumulado, Monto $parte): Monto => $acumulado->mas($parte),
            Monto::cero($moneda),
        );
    }
}
