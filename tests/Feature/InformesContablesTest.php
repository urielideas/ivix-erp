<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\Acciones\RevertirAsiento;
use App\Dominio\Contabilidad\Informes\ArmarBalance;
use App\Dominio\Contabilidad\Informes\ArmarMayor;
use App\Dominio\Contabilidad\Informes\ArmarPosicionDeIva;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los informes que hacen visible la contabilidad.
 *
 * Sin mayor, balance y posición de IVA, los asientos son un archivo que
 * nadie puede leer: el sistema registra pero no informa.
 */
class InformesContablesTest extends TestCase
{
    use RefreshDatabase;

    private Ejercicio $ejercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
    }

    public function test_el_balance_cuadra_en_los_cuatro_totales(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-04-15', '1.1.02.001', '4.1.01.001', '250000.00');
        $this->asiento('2026-05-20', '5.3.03.004', '2.1.01.001', '80000.00');

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);

        $this->assertTrue($balance->totalDebe()->igual($balance->totalHaber()));

        // Que las sumas cuadren no garantiza que los saldos cuadren: eso
        // depende de restar bien cuenta por cuenta.
        $this->assertTrue($balance->totalDeudor()->igual($balance->totalAcreedor()));
        $this->assertTrue($balance->cuadra());
    }

    public function test_el_balance_neutraliza_una_cuenta_con_movimiento_de_ida_y_vuelta(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-03-11', '5.3.03.004', '1.1.01.001', '100000.00');

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);

        $caja = $balance->de('1.1.01.001');

        $this->assertSame(10000000, $caja->debe->centavos());
        $this->assertSame(10000000, $caja->haber->centavos());
        $this->assertTrue($caja->saldo()->esCero());
        $this->assertTrue($caja->saldoDeudor()->esCero());
        $this->assertTrue($caja->saldoAcreedor()->esCero());
    }

    /**
     * Una cuenta de activo con más haber que debe queda del lado acreedor.
     *
     * No alcanza con mirar el tipo de cuenta: un banco girado en descubierto
     * tiene saldo acreedor y pretender lo contrario descuadra el balance.
     */
    public function test_el_saldo_cae_del_lado_que_le_toca_no_del_que_se_espera(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-03-11', '5.3.03.004', '1.1.01.001', '150000.00');

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);
        $caja = $balance->de('1.1.01.001');

        $this->assertSame(5000000, $caja->saldoAcreedor()->centavos());
        $this->assertTrue($caja->saldoDeudor()->esCero());
        $this->assertTrue($balance->cuadra());
    }

    public function test_el_balance_respeta_el_rango_de_fechas(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-06-10', '1.1.01.001', '4.1.01.001', '70000.00');

        $balance = app(ArmarBalance::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(10000000, $balance->de('1.1.01.001')->debe->centavos());
    }

    /**
     * Los dos extremos del rango entran.
     *
     * Dejar afuera el último día es el error clásico: el balance de marzo
     * pierde todo lo del 31.
     */
    public function test_los_dos_extremos_del_rango_entran(): void
    {
        $this->asiento('2026-03-01', '1.1.01.001', '4.1.01.001', '100.00');
        $this->asiento('2026-03-31', '1.1.01.001', '4.1.01.001', '200.00');

        $balance = app(ArmarBalance::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(30000, $balance->de('1.1.01.001')->debe->centavos());
    }

    public function test_un_borrador_no_entra_en_el_balance(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');

        Asiento::query()->create([
            'ejercicio_id' => $this->ejercicio->id,
            'numero' => 999,
            'fecha' => '2026-03-11',
            'concepto' => 'Un borrador',
            'moneda' => 'ARS',
            'estado' => 'borrador',
            'tipo' => TipoAsiento::Normal,
        ])->renglones()->createMany([
            ['orden' => 1, 'plan_cuenta_id' => $this->cuenta('1.1.01.001')->id, 'debe' => 500000, 'haber' => 0],
            ['orden' => 2, 'plan_cuenta_id' => $this->cuenta('4.1.01.001')->id, 'debe' => 0, 'haber' => 500000],
        ]);

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);

        $this->assertSame(10000000, $balance->de('1.1.01.001')->debe->centavos());
    }

    /**
     * El mayor de un período arranca con lo que había antes.
     *
     * Sin saldo anterior, el mayor de junio muestra la cuenta como si
     * hubiera nacido el 1 de junio.
     */
    public function test_el_mayor_arranca_con_el_saldo_anterior(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-06-05', '1.1.01.001', '4.1.01.001', '30000.00');

        $mayor = app(ArmarMayor::class)->handle(
            $this->cuenta('1.1.01.001'),
            $this->ejercicio,
            CarbonImmutable::parse('2026-06-01'),
            CarbonImmutable::parse('2026-06-30'),
        );

        $this->assertSame(10000000, $mayor->saldoAnterior()->centavos());
        $this->assertCount(1, $mayor->movimientos());
        $this->assertSame(13000000, $mayor->saldoFinal()->centavos());
    }

    public function test_el_mayor_lleva_el_saldo_corrido(): void
    {
        $this->asiento('2026-03-01', '1.1.01.001', '4.1.01.001', '100.00');
        $this->asiento('2026-03-02', '5.3.03.004', '1.1.01.001', '30.00');
        $this->asiento('2026-03-03', '1.1.01.001', '4.1.01.001', '5.00');

        $mayor = app(ArmarMayor::class)->handle($this->cuenta('1.1.01.001'), $this->ejercicio);

        $corridos = array_map(
            fn ($m): int => $m->saldo->centavos(),
            $mayor->movimientos(),
        );

        $this->assertSame([10000, 7000, 7500], $corridos);
    }

    public function test_el_mayor_ordena_por_fecha_y_despues_por_numero(): void
    {
        $this->asiento('2026-03-05', '1.1.01.001', '4.1.01.001', '10.00');
        $this->asiento('2026-03-01', '1.1.01.001', '4.1.01.001', '20.00');
        $this->asiento('2026-03-05', '1.1.01.001', '4.1.01.001', '30.00');

        $mayor = app(ArmarMayor::class)->handle($this->cuenta('1.1.01.001'), $this->ejercicio);

        $importes = array_map(fn ($m): int => $m->debe->centavos(), $mayor->movimientos());

        $this->assertSame([2000, 1000, 3000], $importes);
    }

    /**
     * El IVA a pagar es débito menos crédito.
     */
    public function test_la_posicion_de_iva_resta_el_credito_del_debito(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '2.1.02.001', '21000.00');
        $this->asiento('2026-03-15', '1.1.03.001', '2.1.01.001', '8000.00');

        $posicion = app(ArmarPosicionDeIva::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(2100000, $posicion->debito()->centavos());
        $this->assertSame(800000, $posicion->credito()->centavos());
        $this->assertSame(1300000, $posicion->aPagar()->centavos());
        $this->assertFalse($posicion->esSaldoAFavor());
    }

    /**
     * Si el crédito supera al débito no hay nada que pagar: queda a favor.
     *
     * Un «a pagar» negativo se depositaría como si fuera plata.
     */
    public function test_cuando_el_credito_supera_al_debito_queda_saldo_a_favor(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '2.1.02.001', '5000.00');
        $this->asiento('2026-03-15', '1.1.03.001', '2.1.01.001', '18000.00');

        $posicion = app(ArmarPosicionDeIva::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertTrue($posicion->esSaldoAFavor());
        $this->assertTrue($posicion->aPagar()->esCero());
        $this->assertSame(1300000, $posicion->saldoAFavor()->centavos());
    }

    /**
     * Las retenciones y percepciones sufridas son pagos ya hechos.
     */
    public function test_lo_sufrido_se_descuenta_de_lo_que_hay_que_pagar(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '2.1.02.001', '21000.00');
        $this->asiento('2026-03-12', '1.1.03.003', '2.1.01.001', '3000.00');
        $this->asiento('2026-03-13', '1.1.03.002', '1.1.02.001', '2000.00');

        $posicion = app(ArmarPosicionDeIva::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(500000, $posicion->sufrido()->centavos());
        $this->assertSame(1600000, $posicion->aPagar()->centavos());
    }

    /**
     * La posición de un mes no arrastra la del anterior.
     */
    public function test_la_posicion_de_iva_respeta_el_mes(): void
    {
        $this->asiento('2026-02-10', '1.1.02.001', '2.1.02.001', '50000.00');
        $this->asiento('2026-03-10', '1.1.02.001', '2.1.02.001', '21000.00');

        $posicion = app(ArmarPosicionDeIva::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(2100000, $posicion->debito()->centavos());
    }

    /**
     * Revertir no borra: los dos asientos quedan y se compensan.
     */
    public function test_un_asiento_revertido_sigue_estando_y_se_compensa(): void
    {
        $asiento = $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');

        app(RevertirAsiento::class)->handle(
            $asiento,
            CarbonImmutable::parse('2026-03-11'),
            'Estaba mal',
        );

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);
        $caja = $balance->de('1.1.01.001');

        // Los dos movimientos siguen: el libro no se edita.
        $this->assertSame(10000000, $caja->debe->centavos());
        $this->assertSame(10000000, $caja->haber->centavos());
        $this->assertTrue($caja->saldo()->esCero());
    }

    public function test_el_balance_solo_trae_cuentas_con_movimiento(): void
    {
        $this->asiento('2026-03-10', '1.1.01.001', '4.1.01.001', '100000.00');

        $balance = app(ArmarBalance::class)->handle($this->ejercicio);

        $this->assertCount(2, $balance->renglones());
    }

    private function asiento(string $fecha, string $debe, string $haber, string $importe): Asiento
    {
        $monto = Monto::de($importe, Moneda::Ars);

        return app(RegistrarAsiento::class)->handle(
            ejercicio: $this->ejercicio,
            fecha: CarbonImmutable::parse($fecha),
            concepto: 'Movimiento de prueba',
            moneda: Moneda::Ars,
            renglones: [
                RenglonPedido::debeDe($this->cuenta($debe), $monto),
                RenglonPedido::haberDe($this->cuenta($haber), $monto),
            ],
        );
    }

    private function cuenta(string $codigo): PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->firstOrFail();
    }
}
