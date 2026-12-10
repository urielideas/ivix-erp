<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\CargarSaldosDeApertura;
use App\Dominio\Contabilidad\Excepciones\AperturaInvalida;
use App\Dominio\Contabilidad\SaldoDeApertura;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La carga de los saldos con los que arranca el ejercicio, traídos del
 * sistema anterior.
 */
class SaldosDeAperturaTest extends TestCase
{
    use RefreshDatabase;

    private Ejercicio $ejercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
    }

    public function test_carga_los_saldos_como_el_primer_asiento_del_ejercicio(): void
    {
        $asiento = $this->cargar([
            $this->debe('1.1.01.001', '1500000.00'),
            $this->haber('3.1.01.001', '1500000.00'),
        ]);

        $this->assertSame(1, $asiento->numero);
        $this->assertSame(TipoAsiento::Apertura, $asiento->tipo);
        $this->assertTrue($asiento->estaRegistrado());
        $this->assertSame($this->ejercicio->desde->toDateString(), $asiento->fecha->toDateString());
        $this->assertSame(150000000, $asiento->totalDebe()->centavos());
    }

    public function test_el_concepto_dice_de_donde_vienen(): void
    {
        $asiento = $this->cargar([
            $this->debe('1.1.01.001', '100.00'),
            $this->haber('3.1.01.001', '100.00'),
        ]);

        $this->assertStringContainsString('apertura', mb_strtolower($asiento->concepto));
    }

    /**
     * Un balance de apertura que no cuadra significa que falta una cuenta o
     * que un importe se tipeó mal. Dejarlo entrar arrastra el descuadre a
     * todo el ejercicio.
     */
    public function test_rechaza_un_balance_que_no_cuadra(): void
    {
        $this->expectException(AperturaInvalida::class);
        $this->expectExceptionMessageMatches('/no cuadra/');

        $this->cargar([
            $this->debe('1.1.01.001', '1500000.00'),
            $this->haber('3.1.01.001', '1400000.00'),
        ]);
    }

    /**
     * El mensaje tiene que decir cuánto falta: buscar una diferencia de un
     * centavo en doscientas cuentas a ojo es una tarde perdida.
     */
    public function test_el_mensaje_dice_cuanto_es_la_diferencia(): void
    {
        $this->expectExceptionMessageMatches('/1\.000,00/');

        $this->cargar([
            $this->debe('1.1.01.001', '1500000.00'),
            $this->haber('3.1.01.001', '1499000.00'),
        ]);
    }

    /**
     * Las cuentas de resultado arrancan en cero todos los ejercicios: lo que
     * ganó o perdió el anterior ya está en Resultados no asignados. Abrir con
     * saldo en Ventas duplicaría ese resultado.
     */
    public function test_rechaza_una_cuenta_de_resultado(): void
    {
        $this->expectException(AperturaInvalida::class);
        $this->expectExceptionMessageMatches('/arrancan en cero/');

        $this->cargar([
            $this->debe('1.1.01.001', '100.00'),
            $this->haber('4.1.01.001', '100.00'),
        ]);
    }

    public function test_rechaza_una_cuenta_de_resultado_negativo(): void
    {
        $this->expectException(AperturaInvalida::class);

        $this->cargar([
            $this->debe('5.1.01.001', '100.00'),
            $this->haber('3.1.01.001', '100.00'),
        ]);
    }

    /**
     * Si el ejercicio ya tiene movimientos, una apertura posterior los
     * dejaría debajo de un saldo inicial que no existía cuando se cargaron.
     */
    public function test_rechaza_abrir_un_ejercicio_que_ya_tiene_asientos(): void
    {
        Asiento::factory()->registrado()->create(['ejercicio_id' => $this->ejercicio->id]);

        $this->expectException(AperturaInvalida::class);
        $this->expectExceptionMessageMatches('/ya tiene/');

        $this->cargar([
            $this->debe('1.1.01.001', '100.00'),
            $this->haber('3.1.01.001', '100.00'),
        ]);
    }

    public function test_rechaza_una_apertura_vacia(): void
    {
        $this->expectException(AperturaInvalida::class);

        $this->cargar([]);
    }

    public function test_rechaza_un_saldo_en_cero(): void
    {
        $this->expectException(AperturaInvalida::class);
        $this->expectExceptionMessageMatches('/en cero/');

        $this->cargar([
            $this->debe('1.1.01.001', '100.00'),
            $this->debe('1.1.01.002', '0'),
            $this->haber('3.1.01.001', '100.00'),
        ]);
    }

    public function test_rechaza_la_misma_cuenta_dos_veces(): void
    {
        $this->expectException(AperturaInvalida::class);
        $this->expectExceptionMessageMatches('/dos veces/');

        $this->cargar([
            $this->debe('1.1.01.001', '100.00'),
            $this->debe('1.1.01.001', '200.00'),
            $this->haber('3.1.01.001', '300.00'),
        ]);
    }

    public function test_no_deja_nada_a_medias_cuando_falla(): void
    {
        try {
            $this->cargar([
                $this->debe('1.1.01.001', '100.00'),
                $this->haber('3.1.01.001', '90.00'),
            ]);
        } catch (AperturaInvalida) {
            // El fallo es el que se está probando.
        }

        $this->assertDatabaseCount('asientos', 0);
        $this->assertSame(0, $this->ejercicio->fresh()->ultimo_asiento);
    }

    /**
     * Un balance de apertura real: activos, pasivos y patrimonio neto.
     */
    public function test_carga_un_balance_completo(): void
    {
        $asiento = $this->cargar([
            $this->debe('1.1.01.010', '4200000.00'),
            $this->debe('1.1.02.001', '8950000.00'),
            $this->debe('1.1.04.001', '24000000.00'),
            $this->debe('1.2.01.003', '1800000.00'),
            $this->haber('1.2.01.090', '600000.00'),
            $this->haber('2.1.01.001', '5350000.00'),
            $this->haber('2.1.02.002', '1100000.00'),
            $this->haber('3.1.01.001', '25000000.00'),
            $this->haber('3.2.01.001', '6900000.00'),
        ]);

        $this->assertSame(9, $asiento->renglones()->count());
        $this->assertSame(
            $asiento->totalDebe()->centavos(),
            $asiento->totalHaber()->centavos(),
        );
        $this->assertSame(3895000000, $asiento->totalDebe()->centavos());
    }

    /**
     * @param  list<SaldoDeApertura>  $saldos
     */
    private function cargar(array $saldos): Asiento
    {
        return app(CargarSaldosDeApertura::class)->handle($this->ejercicio, $saldos);
    }

    private function debe(string $codigo, string $monto): SaldoDeApertura
    {
        return SaldoDeApertura::deudor($this->cuenta($codigo), Monto::de($monto, Moneda::Ars));
    }

    private function haber(string $codigo, string $monto): SaldoDeApertura
    {
        return SaldoDeApertura::acreedor($this->cuenta($codigo), Monto::de($monto, Moneda::Ars));
    }

    private function cuenta(string $codigo): PlanCuenta
    {
        return PlanCuenta::query()->firstOrCreate(
            ['codigo' => $codigo],
            [
                'nombre' => 'Cuenta '.$codigo,
                'tipo' => match ($codigo[0]) {
                    '1' => TipoCuenta::Activo,
                    '2' => TipoCuenta::Pasivo,
                    '3' => TipoCuenta::PatrimonioNeto,
                    '4' => TipoCuenta::ResultadoPositivo,
                    default => TipoCuenta::ResultadoNegativo,
                },
                'imputable' => true,
                'regularizadora' => str_ends_with($codigo, '090'),
            ],
        );
    }
}
