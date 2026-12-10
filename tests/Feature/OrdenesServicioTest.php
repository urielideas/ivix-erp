<?php

namespace Tests\Feature;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Posventa\Acciones\CerrarOrdenServicio;
use App\Dominio\Posventa\Acciones\RecibirEnServicio;
use App\Dominio\Posventa\EstadoOrden;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use App\Models\Posventa\OrdenServicio;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las órdenes de servicio: lo que pasa cuando un equipo vuelve.
 */
class OrdenesServicioTest extends TestCase
{
    use RefreshDatabase;

    private Producto $robot;

    private Deposito $central;

    private Deposito $taller;

    private Tercero $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->robot = Producto::factory()->conSerie(garantiaMeses: 12)->create(['codigo' => 'GS140']);
        $this->central = Deposito::factory()->create(['codigo' => 'CENTRAL']);
        $this->taller = Deposito::factory()->create(['codigo' => 'TALLER']);
        $this->cliente = Tercero::factory()->create();
    }

    public function test_recibir_un_equipo_abre_la_orden_y_lo_mete_al_taller(): void
    {
        $serie = $this->entregada('2026-03-05');

        $orden = $this->recibirEnServicio($serie, '2026-06-10');

        $this->assertSame(EstadoOrden::Recibida, $orden->estado);
        $this->assertSame($serie->id, $orden->serie_id);
        $this->assertSame($this->cliente->id, $orden->tercero_id);
        $this->assertSame(EstadoSerie::EnServicio, $serie->fresh()->estado);
        $this->assertSame($this->taller->id, $serie->fresh()->deposito_id);
    }

    public function test_la_orden_se_numera_correlativa(): void
    {
        $primera = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');
        $segunda = $this->recibirEnServicio($this->entregada('2026-03-05', 'GS140-0002'), '2026-06-11');

        $this->assertSame('OS-00001', $primera->numero);
        $this->assertSame('OS-00002', $segunda->numero);
    }

    /**
     * La cobertura se decide al recibir y queda congelada.
     *
     * La garantía se vence mientras el equipo está en el taller, y una
     * reparación aceptada como cubierta no puede dejar de estarlo porque el
     * papelerío tardó tres semanas.
     */
    public function test_la_cobertura_se_decide_al_recibir_y_no_cambia_despues(): void
    {
        // Entra faltando doce días para que se venza.
        $serie = $this->entregada('2026-03-05');
        $orden = $this->recibirEnServicio($serie, '2027-02-21');

        $this->assertTrue($orden->en_garantia);

        // Y sale un mes después, con la garantía ya vencida.
        $this->avanzar($orden, EstadoOrden::EnDiagnostico);
        $this->avanzar($orden, EstadoOrden::EnReparacion);
        $this->avanzar($orden, EstadoOrden::Terminada);

        $orden = $this->cerrar($orden, '2027-03-25');

        $this->assertTrue(
            $orden->en_garantia,
            'La cobertura se congela al recibir: el equipo entró en garantía.',
        );
        $this->assertFalse($serie->fresh()->enGarantia(CarbonImmutable::parse('2027-03-25')));
    }

    public function test_un_equipo_fuera_de_garantia_entra_sin_cobertura(): void
    {
        $serie = $this->entregada('2026-03-05');

        $orden = $this->recibirEnServicio($serie, '2027-06-10');

        $this->assertFalse($orden->en_garantia);
    }

    /**
     * Sin fecha de garantía no hay cobertura: no se asume una por las dudas.
     */
    public function test_una_unidad_sin_garantia_entra_sin_cobertura(): void
    {
        $sinGarantia = Producto::factory()->conSerie(garantiaMeses: 0)->create(['codigo' => 'SIN-GAR']);
        $serie = app(RecibirSerie::class)->handle($sinGarantia, '0001', $this->central);
        $serie = app(MoverSerie::class)->handle(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: $this->cliente,
            fecha: CarbonImmutable::parse('2026-03-05'),
        );

        $orden = $this->recibirEnServicio($serie, '2026-04-01');

        $this->assertFalse($orden->en_garantia);
    }

    /**
     * Un equipo que nunca salió no puede volver.
     */
    public function test_no_se_recibe_una_unidad_que_esta_en_stock(): void
    {
        $serie = app(RecibirSerie::class)->handle($this->robot, 'GS140-0001', $this->central);

        $this->expectException(OrdenInvalida::class);
        $this->expectExceptionMessageMatches('/no está en poder de ningún cliente/');

        $this->recibirEnServicio($serie, '2026-06-10');
    }

    /**
     * Dos órdenes abiertas sobre el mismo equipo es trabajo duplicado y
     * repuestos cargados dos veces.
     */
    public function test_no_se_abren_dos_ordenes_sobre_el_mismo_equipo(): void
    {
        $serie = $this->entregada('2026-03-05');
        $this->recibirEnServicio($serie, '2026-06-10');

        $this->expectException(OrdenInvalida::class);
        $this->expectExceptionMessageMatches('/OS-00001/');

        $this->recibirEnServicio($serie->fresh(), '2026-06-11');
    }

    public function test_la_orden_avanza_por_los_pasos_permitidos(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');

        $this->avanzar($orden, EstadoOrden::EnDiagnostico);
        $this->avanzar($orden, EstadoOrden::EsperandoRepuestos);
        $this->avanzar($orden, EstadoOrden::EnReparacion);
        $this->avanzar($orden, EstadoOrden::Terminada);

        $this->assertSame(EstadoOrden::Terminada, $orden->fresh()->estado);
    }

    public function test_rechaza_un_paso_que_el_circuito_no_permite(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');

        $this->expectException(OrdenInvalida::class);

        // No se puede terminar sin haberla ni mirado.
        $this->avanzar($orden, EstadoOrden::Terminada);
    }

    /**
     * Cerrar la orden devuelve el equipo al cliente: son la misma cosa, y si
     * se pudieran hacer por separado quedarían equipos entregados con la
     * orden abierta, o al revés.
     */
    public function test_cerrar_la_orden_devuelve_el_equipo_al_cliente(): void
    {
        $serie = $this->entregada('2026-03-05');
        $orden = $this->recibirEnServicio($serie, '2026-06-10');

        $this->avanzar($orden, EstadoOrden::EnDiagnostico);
        $this->avanzar($orden, EstadoOrden::EnReparacion);
        $this->avanzar($orden, EstadoOrden::Terminada);

        $orden = $this->cerrar($orden, '2026-06-20');

        $this->assertSame(EstadoOrden::Entregada, $orden->estado);
        $this->assertSame('2026-06-20', $orden->entregada_el?->toDateString());
        $this->assertSame(EstadoSerie::Entregada, $serie->fresh()->estado);
        $this->assertNull($serie->fresh()->deposito_id);
        $this->assertSame($this->cliente->id, $serie->fresh()->tercero_id);
    }

    public function test_no_se_cierra_una_orden_que_no_esta_terminada(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');
        $this->avanzar($orden, EstadoOrden::EnDiagnostico);

        $this->expectException(OrdenInvalida::class);
        $this->expectExceptionMessageMatches('/todavía/');

        $this->cerrar($orden, '2026-06-20');
    }

    /**
     * Una orden cubierta por garantía no se le cobra al cliente. Si se
     * pudiera, la garantía no sería garantía.
     */
    public function test_una_orden_en_garantia_no_se_puede_cobrar(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');

        $this->expectException(OrdenInvalida::class);
        $this->expectExceptionMessageMatches('/garantía/');

        $orden->marcarParaCobrar();
    }

    public function test_una_orden_fuera_de_garantia_se_puede_cobrar(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2027-06-10');

        $orden->marcarParaCobrar();

        $this->assertTrue($orden->fresh()->se_cobra);
    }

    /**
     * El movimiento de stock y la orden nacen juntos: si uno fallara, el
     * otro no debería quedar.
     */
    public function test_si_falla_la_apertura_no_queda_nada(): void
    {
        $serie = $this->entregada('2026-03-05');
        $this->recibirEnServicio($serie, '2026-06-10');

        try {
            $this->recibirEnServicio($serie->fresh(), '2026-06-11');
        } catch (OrdenInvalida) {
            // Es el fallo que se está probando.
        }

        $this->assertSame(1, OrdenServicio::query()->count());
        $this->assertSame(3, $serie->fresh()->movimientos()->count());
    }

    public function test_la_orden_dice_cuantos_dias_lleva_en_el_taller(): void
    {
        $orden = $this->recibirEnServicio($this->entregada('2026-03-05'), '2026-06-10');

        $this->assertSame(11, $orden->diasEnTaller(CarbonImmutable::parse('2026-06-21')));
    }

    private function entregada(string $cuando, string $numero = 'GS140-0001'): Serie
    {
        $serie = app(RecibirSerie::class)->handle($this->robot, $numero, $this->central);

        return app(MoverSerie::class)->handle(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: $this->cliente,
            fecha: CarbonImmutable::parse($cuando),
        );
    }

    private function recibirEnServicio(Serie $serie, string $cuando): OrdenServicio
    {
        return app(RecibirEnServicio::class)->handle(
            serie: $serie,
            deposito: $this->taller,
            fallaDeclarada: 'Ruido en el motor del cepillo lateral.',
            fecha: CarbonImmutable::parse($cuando),
        );
    }

    private function avanzar(OrdenServicio $orden, EstadoOrden $estado): void
    {
        $orden->pasarA($estado);
    }

    private function cerrar(OrdenServicio $orden, string $cuando): OrdenServicio
    {
        return app(CerrarOrdenServicio::class)->handle(
            orden: $orden,
            fecha: CarbonImmutable::parse($cuando),
            diagnostico: 'Se cambió el rodamiento del cepillo lateral.',
        );
    }
}
