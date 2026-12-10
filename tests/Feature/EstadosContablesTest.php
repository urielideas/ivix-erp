<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\Informes\ArmarEstadoDeResultados;
use App\Dominio\Contabilidad\Informes\ArmarSituacionPatrimonial;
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
 * Los dos estados que la empresa presenta y que el dueño mira.
 *
 * El balance de sumas y saldos es un paso intermedio: sirve para controlar
 * que la contabilidad cierre, no para saber cómo va la empresa. Eso lo
 * dicen estos dos.
 */
class EstadosContablesTest extends TestCase
{
    use RefreshDatabase;

    private Ejercicio $ejercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);

        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
    }

    // ───────────────────────────────── estado de resultados

    public function test_el_resultado_es_lo_que_entro_menos_lo_que_salio(): void
    {
        // Vendió 1.000.000 y gastó 300.000.
        $this->asiento('2026-03-10', '1.1.02.001', '4.1.01.001', '1000000.00');
        $this->asiento('2026-03-15', '5.3.03.004', '1.1.01.001', '300000.00');

        $estado = app(ArmarEstadoDeResultados::class)->handle($this->ejercicio);

        $this->assertSame(100000000, $estado->ingresos()->centavos());
        $this->assertSame(30000000, $estado->gastos()->centavos());
        $this->assertSame(70000000, $estado->resultado()->centavos());
        $this->assertTrue($estado->esGanancia());
    }

    /**
     * Perder plata tiene que verse como pérdida, no como un número menos.
     */
    public function test_cuando_se_pierde_lo_dice(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '4.1.01.001', '200000.00');
        $this->asiento('2026-03-15', '5.3.03.004', '1.1.01.001', '500000.00');

        $estado = app(ArmarEstadoDeResultados::class)->handle($this->ejercicio);

        $this->assertSame(-30000000, $estado->resultado()->centavos());
        $this->assertFalse($estado->esGanancia());
        $this->assertTrue($estado->esPerdida());
    }

    /**
     * Las cuentas patrimoniales no son resultado.
     *
     * Un cobro mueve plata de una cuenta a otra y no gana nada. Contarlo
     * como ingreso mostraría una ganancia que no existe.
     */
    public function test_mover_plata_entre_cuentas_no_es_resultado(): void
    {
        $this->asiento('2026-03-10', '1.1.01.010', '1.1.01.001', '500000.00');

        $estado = app(ArmarEstadoDeResultados::class)->handle($this->ejercicio);

        $this->assertTrue($estado->resultado()->esCero());
        $this->assertTrue($estado->estaVacio());
    }

    /**
     * El estado de resultados es de un período, no a una fecha.
     */
    public function test_el_resultado_es_del_periodo_que_se_pide(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-07-10', '1.1.02.001', '4.1.01.001', '400000.00');

        $primerTrimestre = app(ArmarEstadoDeResultados::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(10000000, $primerTrimestre->ingresos()->centavos());
    }

    public function test_agrupa_los_ingresos_y_los_gastos_por_cuenta(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '4.1.01.001', '100000.00');
        $this->asiento('2026-03-11', '1.1.02.001', '4.1.01.001', '50000.00');
        $this->asiento('2026-03-12', '5.3.03.004', '1.1.01.001', '20000.00');

        $estado = app(ArmarEstadoDeResultados::class)->handle($this->ejercicio);

        $this->assertCount(1, $estado->renglonesDeIngresos());
        $this->assertCount(1, $estado->renglonesDeGastos());
        $this->assertSame(15000000, $estado->renglonesDeIngresos()[0]->importe->centavos());
    }

    /**
     * La refundición cierra las cuentas de resultado contra el patrimonio.
     * Si entrara en el estado, el resultado del ejercicio daría cero.
     */
    public function test_la_refundicion_no_entra_en_el_resultado(): void
    {
        $this->asiento('2026-03-10', '1.1.02.001', '4.1.01.001', '600000.00');

        $this->asiento(
            '2026-12-31',
            '4.1.01.001',
            '3.2.01.002',
            '600000.00',
            TipoAsiento::Refundicion,
        );

        $estado = app(ArmarEstadoDeResultados::class)->handle($this->ejercicio);

        $this->assertSame(60000000, $estado->ingresos()->centavos());
    }

    // ───────────────────────────────── situación patrimonial

    public function test_el_activo_es_igual_al_pasivo_mas_el_patrimonio(): void
    {
        // Aporte de capital: 2.000.000 al banco.
        $this->asiento('2026-01-02', '1.1.01.010', '3.1.01.001', '2000000.00');
        // Compra a crédito: mercadería 800.000 contra proveedores.
        $this->asiento('2026-02-10', '1.1.04.001', '2.1.01.001', '800000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $this->assertSame(280000000, $situacion->activo()->centavos());
        $this->assertSame(80000000, $situacion->pasivo()->centavos());
        $this->assertSame(200000000, $situacion->patrimonioNeto()->centavos());
        $this->assertTrue($situacion->cuadra());
    }

    /**
     * La que justifica el informe: el resultado del ejercicio es parte del
     * patrimonio neto aunque todavía no se haya refundido.
     *
     * Sin esto el activo no cierra con pasivo más patrimonio, y el estado
     * queda inservible justo cuando más se usa: antes del cierre.
     */
    public function test_el_resultado_del_ejercicio_entra_en_el_patrimonio(): void
    {
        $this->asiento('2026-01-02', '1.1.01.010', '3.1.01.001', '1000000.00');
        // Una venta cobrada: el activo sube 500.000 y nadie la refundió.
        $this->asiento('2026-03-10', '1.1.01.010', '4.1.01.001', '500000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $this->assertSame(150000000, $situacion->activo()->centavos());
        $this->assertSame(0, $situacion->pasivo()->centavos());
        $this->assertSame(50000000, $situacion->resultadoDelEjercicio()->centavos());
        $this->assertSame(150000000, $situacion->patrimonioNeto()->centavos());
        $this->assertTrue($situacion->cuadra());
    }

    /**
     * Las cuentas de resultado no se listan en la situación patrimonial:
     * van resumidas en una línea del patrimonio.
     */
    public function test_las_cuentas_de_resultado_no_se_listan(): void
    {
        $this->asiento('2026-03-10', '1.1.01.010', '4.1.01.001', '500000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $codigos = array_map(
            fn ($r): string => $r->cuenta->codigo,
            [...$situacion->renglonesDeActivo(), ...$situacion->renglonesDePasivo(), ...$situacion->renglonesDePatrimonio()],
        );

        $this->assertNotContains('4.1.01.001', $codigos);
    }

    /**
     * La situación patrimonial es a una fecha, no de un período: arranca en
     * el primer día del ejercicio siempre, porque un activo no "pasa" como
     * pasa una venta.
     */
    public function test_la_situacion_es_a_una_fecha_y_acumula_desde_el_inicio(): void
    {
        $this->asiento('2026-01-02', '1.1.01.010', '3.1.01.001', '1000000.00');
        $this->asiento('2026-06-10', '1.1.01.010', '3.1.01.001', '300000.00');

        $alSemestre = app(ArmarSituacionPatrimonial::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-06-30'),
        );

        // Los dos aportes, no solo el de junio.
        $this->assertSame(130000000, $alSemestre->activo()->centavos());

        $alCierreDeMarzo = app(ArmarSituacionPatrimonial::class)->handle(
            $this->ejercicio,
            CarbonImmutable::parse('2026-03-31'),
        );

        $this->assertSame(100000000, $alCierreDeMarzo->activo()->centavos());
    }

    /**
     * Un banco girado en descubierto es un pasivo, no un activo negativo.
     */
    public function test_una_cuenta_de_activo_con_saldo_acreedor_va_al_pasivo(): void
    {
        $this->asiento('2026-01-02', '1.1.01.001', '3.1.01.001', '100000.00');
        // Se paga más de lo que había en el banco: queda en descubierto.
        $this->asiento('2026-02-10', '5.3.03.004', '1.1.01.010', '250000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $enPasivo = array_map(
            fn ($r): string => $r->cuenta->codigo,
            $situacion->renglonesDePasivo(),
        );

        $this->assertContains('1.1.01.010', $enPasivo);
        $this->assertSame(25000000, $situacion->pasivo()->centavos());
    }

    /**
     * Una regularizadora del activo resta en el activo, no suma al pasivo.
     *
     * La amortización acumulada tiene saldo acreedor por naturaleza, pero no
     * es una deuda: es cuánto del bien ya se consumió. Mandarla al pasivo
     * infla los dos lados por el mismo importe —el total cuadra igual— y
     * muestra una empresa que tiene más y debe más de lo que es.
     */
    public function test_una_regularizadora_del_activo_resta_en_el_activo(): void
    {
        // Un equipo de 1.000.000 amortizado en 250.000.
        $this->asiento('2026-01-02', '1.2.01.003', '3.1.01.001', '1000000.00');
        $this->asiento('2026-12-31', '5.3.04.001', '1.2.01.090', '250000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $enPasivo = array_map(
            fn ($r): string => $r->cuenta->codigo,
            $situacion->renglonesDePasivo(),
        );

        $this->assertNotContains('1.2.01.090', $enPasivo);
        $this->assertTrue($situacion->pasivo()->esCero());

        // El activo queda en el valor que de verdad tiene el equipo.
        $this->assertSame(75000000, $situacion->activo()->centavos());
        $this->assertTrue($situacion->cuadra());
    }

    /**
     * Y se ve como resta, no como un activo más.
     */
    public function test_la_regularizadora_se_lista_en_negativo(): void
    {
        $this->asiento('2026-01-02', '1.2.01.003', '3.1.01.001', '1000000.00');
        $this->asiento('2026-12-31', '5.3.04.001', '1.2.01.090', '250000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $renglon = collect($situacion->renglonesDeActivo())
            ->firstWhere(fn ($r): bool => $r->cuenta->codigo === '1.2.01.090');

        $this->assertNotNull($renglon);
        $this->assertSame(-25000000, $renglon->importe->centavos());
    }

    public function test_el_activo_se_agrupa_por_rubro(): void
    {
        $this->asiento('2026-01-02', '1.1.01.010', '3.1.01.001', '1000000.00');
        $this->asiento('2026-02-10', '1.1.04.001', '2.1.01.001', '400000.00');

        $situacion = app(ArmarSituacionPatrimonial::class)->handle($this->ejercicio);

        $rubros = $situacion->rubrosDeActivo();

        $this->assertArrayHasKey('1.1', $rubros);
        $this->assertSame(140000000, $rubros['1.1']->centavos());
    }

    private function asiento(
        string $fecha,
        string $debe,
        string $haber,
        string $importe,
        TipoAsiento $tipo = TipoAsiento::Normal,
    ): Asiento {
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
            tipo: $tipo,
        );
    }

    private function cuenta(string $codigo): PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->firstOrFail();
    }
}
