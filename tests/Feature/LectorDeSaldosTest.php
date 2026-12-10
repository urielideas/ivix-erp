<?php

namespace Tests\Feature;

use App\Dominio\Contabilidad\FormatoDecimal;
use App\Dominio\Contabilidad\LectorDeSaldos;
use App\Dominio\Contabilidad\LecturaDeSaldos;
use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La lectura del archivo con los saldos del sistema anterior.
 */
class LectorDeSaldosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cuenta('1.1.01.001', TipoCuenta::Activo);
        $this->cuenta('1.1.02.001', TipoCuenta::Activo);
        $this->cuenta('2.1.01.001', TipoCuenta::Pasivo);
        $this->cuenta('3.1.01.001', TipoCuenta::PatrimonioNeto);
    }

    public function test_lee_un_archivo_con_punto_y_coma(): void
    {
        $lectura = $this->leer(<<<'CSV'
            codigo;debe;haber
            1.1.01.001;1500000,00;
            3.1.01.001;;1500000,00
            CSV);

        $this->assertSame([], $lectura->errores);
        $this->assertCount(2, $lectura->saldos);
        $this->assertSame(150000000, $lectura->saldos[0]->monto->centavos());
        $this->assertTrue($lectura->saldos[0]->alDebe);
        $this->assertFalse($lectura->saldos[1]->alDebe);
    }

    public function test_lee_un_archivo_con_comas_como_separador_de_columna(): void
    {
        $lectura = $this->leer(
            "codigo,debe,haber\n1.1.01.001,1500000.00,\n3.1.01.001,,1500000.00",
            FormatoDecimal::Punto,
        );

        $this->assertSame([], $lectura->errores);
        $this->assertSame(150000000, $lectura->saldos[0]->monto->centavos());
    }

    public function test_funciona_sin_encabezado(): void
    {
        $lectura = $this->leer("1.1.01.001;100,00;\n3.1.01.001;;100,00");

        $this->assertSame([], $lectura->errores);
        $this->assertCount(2, $lectura->saldos);
    }

    /**
     * Es el riesgo real de este archivo: leer «1.500,00» con el formato
     * equivocado da mil quinientos pesos o un peso con cincuenta, y nadie lo
     * nota hasta que el balance no cierra. Por eso el formato se elige y no
     * se adivina.
     */
    public function test_el_formato_decimal_se_respeta_y_no_se_adivina(): void
    {
        $conComa = $this->leer("1.1.01.001;1.500,00;\n3.1.01.001;;1.500,00", FormatoDecimal::Coma);
        $conPunto = $this->leer("1.1.01.001;1,500.00;\n3.1.01.001;;1,500.00", FormatoDecimal::Punto);

        $this->assertSame(150000, $conComa->saldos[0]->monto->centavos());
        $this->assertSame(150000, $conPunto->saldos[0]->monto->centavos());
    }

    public function test_avisa_cuando_la_cuenta_no_existe(): void
    {
        $lectura = $this->leer('9.9.99.999;100,00;');

        $this->assertCount(1, $lectura->errores);
        $this->assertStringContainsString('9.9.99.999', $lectura->errores[0]);
        $this->assertStringContainsString('Renglón 1', $lectura->errores[0]);
    }

    public function test_avisa_cuando_el_importe_no_se_entiende(): void
    {
        $lectura = $this->leer('1.1.01.001;mil quinientos;');

        $this->assertCount(1, $lectura->errores);
        $this->assertStringContainsString('mil quinientos', $lectura->errores[0]);
    }

    /**
     * Una cuenta con importe en las dos columnas es un error de exportación
     * del sistema viejo, y sumarlas o restarlas por nuestra cuenta sería
     * inventar un saldo.
     */
    public function test_avisa_cuando_hay_importe_en_las_dos_columnas(): void
    {
        $lectura = $this->leer('1.1.01.001;100,00;50,00');

        $this->assertCount(1, $lectura->errores);
        $this->assertStringContainsString('las dos columnas', $lectura->errores[0]);
    }

    public function test_saltea_los_renglones_vacios(): void
    {
        $lectura = $this->leer("1.1.01.001;100,00;\n\n   \n3.1.01.001;;100,00");

        $this->assertSame([], $lectura->errores);
        $this->assertCount(2, $lectura->saldos);
    }

    /**
     * Una cuenta en cero no es un error del archivo: el sistema viejo las
     * exporta igual. Se ignora en vez de frenar la importación entera.
     */
    public function test_ignora_las_cuentas_en_cero(): void
    {
        $lectura = $this->leer("1.1.01.001;100,00;\n1.1.02.001;0,00;\n3.1.01.001;;100,00");

        $this->assertSame([], $lectura->errores);
        $this->assertCount(2, $lectura->saldos);
    }

    public function test_informa_los_totales_y_la_diferencia(): void
    {
        $lectura = $this->leer("1.1.01.001;1000,00;\n3.1.01.001;;900,00");

        $this->assertSame(100000, $lectura->totalDebe()->centavos());
        $this->assertSame(90000, $lectura->totalHaber()->centavos());
        $this->assertSame(10000, $lectura->diferencia()->centavos());
        $this->assertFalse($lectura->cuadra());
    }

    public function test_cuando_cuadra_lo_dice(): void
    {
        $lectura = $this->leer("1.1.01.001;1000,00;\n3.1.01.001;;1000,00");

        $this->assertTrue($lectura->cuadra());
        $this->assertTrue($lectura->diferencia()->esCero());
    }

    public function test_acepta_importes_negativos_invirtiendo_el_lado(): void
    {
        $lectura = $this->leer('2.1.01.001;-500,00;');

        $this->assertSame([], $lectura->errores);
        $this->assertSame(50000, $lectura->saldos[0]->monto->centavos());
        $this->assertFalse($lectura->saldos[0]->alDebe);
    }

    public function test_junta_todos_los_errores_y_no_para_en_el_primero(): void
    {
        $lectura = $this->leer("9.9.99.999;100,00;\n1.1.01.001;ochenta;\n1.1.02.001;10,00;20,00");

        $this->assertCount(3, $lectura->errores);
        $this->assertSame([], $lectura->saldos);
    }

    private function leer(string $csv, FormatoDecimal $formato = FormatoDecimal::Coma): LecturaDeSaldos
    {
        return (new LectorDeSaldos($formato))->leer($csv);
    }

    private function cuenta(string $codigo, TipoCuenta $tipo): PlanCuenta
    {
        return PlanCuenta::query()->create([
            'codigo' => $codigo,
            'nombre' => 'Cuenta '.$codigo,
            'tipo' => $tipo,
            'imputable' => true,
        ]);
    }
}
