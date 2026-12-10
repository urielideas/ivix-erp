<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\Excepciones\AsientoInvalido;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\Periodo;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarAsientoTest extends TestCase
{
    use RefreshDatabase;

    private Ejercicio $ejercicio;

    private PlanCuenta $caja;

    private PlanCuenta $ventas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
        $this->caja = PlanCuenta::factory()->imputable()->de(TipoCuenta::Activo)->create([
            'codigo' => '1.1.01.001',
            'nombre' => 'Caja en pesos',
        ]);
        $this->ventas = PlanCuenta::factory()->imputable()->de(TipoCuenta::ResultadoPositivo)->create([
            'codigo' => '4.1.01.001',
            'nombre' => 'Ventas de equipos',
        ]);
    }

    public function test_registra_un_asiento_balanceado_con_numero_correlativo(): void
    {
        $asiento = $this->registrar([
            RenglonPedido::debe($this->caja, '121.00'),
            RenglonPedido::haber($this->ventas, '121.00'),
        ]);

        $this->assertSame(1, $asiento->numero);
        $this->assertTrue($asiento->estaRegistrado());
        $this->assertSame(12100, $asiento->totalDebe()->centavos());
        $this->assertSame(12100, $asiento->totalHaber()->centavos());
        $this->assertDatabaseCount('asiento_renglones', 2);
        $this->assertDatabaseCount('asientos', 1);
    }

    public function test_numera_correlativo_dentro_del_ejercicio(): void
    {
        $primero = $this->registrar($this->renglonesBalanceados());
        $segundo = $this->registrar($this->renglonesBalanceados());
        $tercero = $this->registrar($this->renglonesBalanceados());

        $this->assertSame([1, 2, 3], [$primero->numero, $segundo->numero, $tercero->numero]);
        $this->assertSame(3, $this->ejercicio->fresh()->ultimo_asiento);
    }

    public function test_cada_ejercicio_tiene_su_propia_numeracion(): void
    {
        $otro = Ejercicio::factory()->abierto()->delAnio(2027)->create();

        $deEste = $this->registrar($this->renglonesBalanceados());
        $delOtro = app(RegistrarAsiento::class)->handle(
            ejercicio: $otro,
            fecha: $otro->desde,
            concepto: 'Apertura',
            moneda: Moneda::Ars,
            renglones: $this->renglonesBalanceados(),
        );

        $this->assertSame(1, $deEste->numero);
        $this->assertSame(1, $delOtro->numero);
    }

    public function test_rechaza_un_asiento_descuadrado(): void
    {
        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/no cuadra/');

        $this->registrar([
            RenglonPedido::debe($this->caja, '121.00'),
            RenglonPedido::haber($this->ventas, '100.00'),
        ]);
    }

    public function test_rechaza_un_descuadre_de_un_solo_centavo(): void
    {
        $this->expectException(AsientoInvalido::class);

        $this->registrar([
            RenglonPedido::debe($this->caja, '121.00'),
            RenglonPedido::haber($this->ventas, '120.99'),
        ]);
    }

    public function test_rechaza_un_asiento_con_un_solo_renglon(): void
    {
        $this->expectException(AsientoInvalido::class);

        $this->registrar([RenglonPedido::debe($this->caja, '121.00')]);
    }

    public function test_rechaza_imputar_a_una_cuenta_de_agrupacion(): void
    {
        $grupo = PlanCuenta::factory()->deAgrupacion()->create(['codigo' => '1.1']);

        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/no acepta imputaciones/');

        $this->registrar([
            RenglonPedido::debe($grupo, '121.00'),
            RenglonPedido::haber($this->ventas, '121.00'),
        ]);
    }

    public function test_rechaza_imputar_a_una_cuenta_inactiva(): void
    {
        $vieja = PlanCuenta::factory()->inactiva()->create(['codigo' => '1.1.01.009']);

        $this->expectException(AsientoInvalido::class);

        $this->registrar([
            RenglonPedido::debe($vieja, '121.00'),
            RenglonPedido::haber($this->ventas, '121.00'),
        ]);
    }

    public function test_rechaza_una_fecha_fuera_del_ejercicio(): void
    {
        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/fuera del ejercicio/');

        $this->registrar($this->renglonesBalanceados(), fecha: CarbonImmutable::create(2025, 12, 31));
    }

    public function test_rechaza_un_ejercicio_cerrado(): void
    {
        $cerrado = Ejercicio::factory()->cerrado()->delAnio(2024)->create();

        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/está cerrado/');

        app(RegistrarAsiento::class)->handle(
            ejercicio: $cerrado,
            fecha: $cerrado->desde,
            concepto: 'Tardío',
            moneda: Moneda::Ars,
            renglones: $this->renglonesBalanceados(),
        );
    }

    public function test_rechaza_un_periodo_cerrado(): void
    {
        $fecha = CarbonImmutable::create(2026, 3, 10);
        Periodo::factory()->cerrado()->delMesDe($fecha)->create([
            'ejercicio_id' => $this->ejercicio->id,
        ]);

        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/período/');

        $this->registrar($this->renglonesBalanceados(), fecha: $fecha);
    }

    public function test_acepta_una_fecha_de_un_periodo_abierto(): void
    {
        $fecha = CarbonImmutable::create(2026, 3, 10);
        Periodo::factory()->delMesDe($fecha)->create(['ejercicio_id' => $this->ejercicio->id]);

        $asiento = $this->registrar($this->renglonesBalanceados(), fecha: $fecha);

        $this->assertTrue($asiento->estaRegistrado());
    }

    public function test_rechaza_un_renglon_en_cero(): void
    {
        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/importe/');

        $this->registrar([
            RenglonPedido::debe($this->caja, '0'),
            RenglonPedido::haber($this->ventas, '0'),
        ]);
    }

    public function test_rechaza_un_renglon_negativo(): void
    {
        $this->expectException(AsientoInvalido::class);

        $this->registrar([
            RenglonPedido::debe($this->caja, '-121.00'),
            RenglonPedido::haber($this->ventas, '-121.00'),
        ]);
    }

    public function test_rechaza_renglones_en_otra_moneda_que_el_asiento(): void
    {
        $this->expectException(AsientoInvalido::class);
        $this->expectExceptionMessageMatches('/moneda del asiento/');

        $this->registrar([
            RenglonPedido::debe($this->caja, '121.00', Moneda::Usd),
            RenglonPedido::haber($this->ventas, '121.00', Moneda::Usd),
        ]);
    }

    /**
     * Un asiento que no se pudo registrar no deja ni el encabezado ni el
     * número consumido: lo contrario deja saltos en el Libro Diario.
     */
    public function test_no_deja_nada_a_medias_cuando_falla(): void
    {
        try {
            $this->registrar([
                RenglonPedido::debe($this->caja, '121.00'),
                RenglonPedido::haber($this->ventas, '100.00'),
            ]);
        } catch (AsientoInvalido) {
            // El fallo es el que se está probando.
        }

        $this->assertDatabaseCount('asientos', 0);
        $this->assertDatabaseCount('asiento_renglones', 0);
        $this->assertSame(0, $this->ejercicio->fresh()->ultimo_asiento);
    }

    public function test_guarda_el_comprobante_que_lo_origino(): void
    {
        $otroAsiento = Asiento::factory()->registrado()->create([
            'ejercicio_id' => $this->ejercicio->id,
        ]);

        $asiento = app(RegistrarAsiento::class)->handle(
            ejercicio: $this->ejercicio,
            fecha: $this->ejercicio->desde,
            concepto: 'Con origen',
            moneda: Moneda::Ars,
            renglones: $this->renglonesBalanceados(),
            origen: $otroAsiento,
        );

        $this->assertSame(Asiento::class, $asiento->origen_type);
        $this->assertSame($otroAsiento->id, $asiento->origen_id);
    }

    public function test_guarda_el_importe_en_moneda_de_origen_y_la_cotizacion(): void
    {
        $asiento = $this->registrar([
            RenglonPedido::debe($this->caja, '158000.00')
                ->enMonedaOrigen(Monto::de('100.00', Moneda::Usd), '1580.00'),
            RenglonPedido::haber($this->ventas, '158000.00'),
        ]);

        $renglon = $asiento->renglones->first();

        $this->assertSame(10000, $renglon->importe_origen);
        $this->assertSame('USD', $renglon->moneda_origen);
        $this->assertSame('1580.00', $renglon->cotizacion);
    }

    public function test_numera_los_renglones_en_el_orden_pedido(): void
    {
        $asiento = $this->registrar([
            RenglonPedido::debe($this->caja, '121.00'),
            RenglonPedido::haber($this->ventas, '100.00'),
            RenglonPedido::haber($this->ventas, '21.00'),
        ]);

        $this->assertSame([1, 2, 3], $asiento->renglones->pluck('orden')->all());
    }

    /**
     * @param  list<RenglonPedido>  $renglones
     */
    private function registrar(array $renglones, ?CarbonImmutable $fecha = null): Asiento
    {
        return app(RegistrarAsiento::class)->handle(
            ejercicio: $this->ejercicio,
            fecha: $fecha ?? $this->ejercicio->desde,
            concepto: 'Prueba',
            moneda: Moneda::Ars,
            renglones: $renglones,
        );
    }

    /**
     * @return list<RenglonPedido>
     */
    private function renglonesBalanceados(): array
    {
        return [
            RenglonPedido::debe($this->caja, '121.00'),
            RenglonPedido::haber($this->ventas, '121.00'),
        ];
    }
}
