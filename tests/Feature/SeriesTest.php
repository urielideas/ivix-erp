<?php

namespace Tests\Feature;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\Excepciones\MovimientoInvalido;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\MovimientoStock;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El seguimiento de cada unidad física por su número de serie.
 */
class SeriesTest extends TestCase
{
    use RefreshDatabase;

    private Producto $robot;

    private Deposito $central;

    private Deposito $taller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->robot = Producto::factory()->conSerie()->create(['codigo' => 'GS140']);
        $this->central = Deposito::factory()->create(['codigo' => 'CENTRAL']);
        $this->taller = Deposito::factory()->create(['codigo' => 'TALLER']);
    }

    public function test_recibir_una_serie_la_deja_en_stock_en_el_deposito(): void
    {
        $serie = $this->recibir('GS140-0001');

        $this->assertSame(EstadoSerie::EnStock, $serie->estado);
        $this->assertSame($this->central->id, $serie->deposito_id);
        $this->assertNull($serie->tercero_id);
    }

    public function test_la_recepcion_queda_como_el_primer_movimiento(): void
    {
        $serie = $this->recibir('GS140-0001');

        $movimientos = $serie->movimientos()->orderBy('id')->get();

        $this->assertCount(1, $movimientos);
        $this->assertSame(MotivoMovimiento::Recepcion, $movimientos[0]->motivo);
        $this->assertNull($movimientos[0]->estado_anterior);
        $this->assertSame(EstadoSerie::EnStock, $movimientos[0]->estado_nuevo);
    }

    /**
     * Dos productos distintos pueden tener la serie «0001» cada uno; lo que
     * no puede haber es la misma serie dos veces para el mismo producto.
     */
    public function test_el_numero_de_serie_es_unico_dentro_del_producto(): void
    {
        $this->recibir('GS140-0001');

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/ya está/');

        $this->recibir('GS140-0001');
    }

    public function test_el_mismo_numero_sirve_para_otro_producto(): void
    {
        $this->recibir('0001');

        $otro = Producto::factory()->conSerie()->create(['codigo' => 'CEPILLO']);
        $serie = app(RecibirSerie::class)->handle($otro, '0001', $this->central);

        $this->assertSame(EstadoSerie::EnStock, $serie->estado);
        $this->assertSame(2, Serie::query()->where('numero', '0001')->count());
    }

    /**
     * Un producto que no lleva serie no tiene unidades individuales que
     * seguir: cargarle una es inventar un control que nadie va a sostener.
     */
    public function test_no_se_puede_dar_serie_a_un_producto_que_no_lleva(): void
    {
        $tornillo = Producto::factory()->create(['codigo' => 'TORNILLO', 'lleva_serie' => false]);

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/no lleva número de serie/');

        app(RecibirSerie::class)->handle($tornillo, '0001', $this->central);
    }

    public function test_entregar_una_serie_la_pone_en_poder_del_cliente(): void
    {
        $serie = $this->recibir('GS140-0001');
        $cliente = Tercero::factory()->create();

        $serie = $this->mover($serie, EstadoSerie::Entregada, MotivoMovimiento::Entrega, tercero: $cliente);

        $this->assertSame(EstadoSerie::Entregada, $serie->estado);
        $this->assertSame($cliente->id, $serie->tercero_id);
        $this->assertNull($serie->deposito_id, 'Una unidad entregada no está en ningún depósito nuestro.');
    }

    /**
     * Sin saber a quién se le entregó no hay garantía que reclamar ni
     * service que atender.
     */
    public function test_entregar_exige_decir_a_quien(): void
    {
        $serie = $this->recibir('GS140-0001');

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/a quién/');

        $this->mover($serie, EstadoSerie::Entregada, MotivoMovimiento::Entrega);
    }

    public function test_una_unidad_que_vuelve_por_servicio_entra_a_un_deposito(): void
    {
        $serie = $this->entregada('GS140-0001');

        $serie = $this->mover(
            $serie,
            EstadoSerie::EnServicio,
            MotivoMovimiento::IngresoPorServicio,
            deposito: $this->taller,
        );

        $this->assertSame(EstadoSerie::EnServicio, $serie->estado);
        $this->assertSame($this->taller->id, $serie->deposito_id);
        $this->assertNotNull($serie->tercero_id, 'Sigue siendo del cliente aunque esté en el taller.');
    }

    /**
     * Si está en nuestro poder, está en algún lado. Una unidad en casa sin
     * depósito no se puede contar ni encontrar.
     */
    public function test_una_unidad_en_casa_exige_deposito(): void
    {
        $serie = $this->entregada('GS140-0001');

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/depósito/');

        $this->mover($serie, EstadoSerie::EnServicio, MotivoMovimiento::IngresoPorServicio);
    }

    public function test_rechaza_un_paso_que_el_ciclo_de_vida_no_permite(): void
    {
        $serie = $this->recibir('GS140-0001');

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/En stock.*En servicio/s');

        $this->mover($serie, EstadoSerie::EnServicio, MotivoMovimiento::IngresoPorServicio, deposito: $this->taller);
    }

    public function test_una_unidad_de_baja_no_se_mueve_mas(): void
    {
        $serie = $this->recibir('GS140-0001');
        $serie = $this->mover($serie, EstadoSerie::DeBaja, MotivoMovimiento::Baja);

        $this->expectException(MovimientoInvalido::class);

        $this->mover($serie, EstadoSerie::EnStock, MotivoMovimiento::Ajuste, deposito: $this->central);
    }

    /**
     * El invariante que sostiene todo lo demás: el estado que se ve es
     * siempre el del último movimiento. Si se separan, la ficha miente y la
     * historia no se puede reconstruir.
     */
    public function test_el_estado_de_la_serie_es_siempre_el_del_ultimo_movimiento(): void
    {
        $serie = $this->recibir('GS140-0001');
        $cliente = Tercero::factory()->create();

        $serie = $this->mover($serie, EstadoSerie::Reservada, MotivoMovimiento::Reserva);
        $serie = $this->mover($serie, EstadoSerie::Entregada, MotivoMovimiento::Entrega, tercero: $cliente);
        $serie = $this->mover($serie, EstadoSerie::EnServicio, MotivoMovimiento::IngresoPorServicio, deposito: $this->taller);
        $serie = $this->mover($serie, EstadoSerie::Entregada, MotivoMovimiento::Devolucion, tercero: $cliente);

        $ultimo = $serie->movimientos()->orderByDesc('id')->first();

        $this->assertSame(5, $serie->movimientos()->count());
        $this->assertSame($serie->estado, $ultimo->estado_nuevo);
        $this->assertSame(EstadoSerie::EnServicio, $ultimo->estado_anterior);
    }

    /**
     * Un movimiento rechazado no deja rastro: si quedara anotado, la
     * historia diría que pasó algo que no pasó.
     */
    public function test_un_movimiento_rechazado_no_se_anota(): void
    {
        $serie = $this->recibir('GS140-0001');

        try {
            $this->mover($serie, EstadoSerie::EnServicio, MotivoMovimiento::IngresoPorServicio, deposito: $this->taller);
        } catch (MovimientoInvalido) {
            // Es el fallo que se está probando.
        }

        $this->assertSame(1, $serie->fresh()->movimientos()->count());
        $this->assertSame(EstadoSerie::EnStock, $serie->fresh()->estado);
    }

    public function test_el_traslado_entre_depositos_no_cambia_el_estado(): void
    {
        $serie = $this->recibir('GS140-0001');

        $serie = $this->mover($serie, EstadoSerie::EnStock, MotivoMovimiento::Traslado, deposito: $this->taller);

        $this->assertSame(EstadoSerie::EnStock, $serie->estado);
        $this->assertSame($this->taller->id, $serie->deposito_id);

        $ultimo = $serie->movimientos()->orderByDesc('id')->first();
        $this->assertSame($this->central->id, $ultimo->deposito_origen_id);
        $this->assertSame($this->taller->id, $ultimo->deposito_destino_id);
    }

    /**
     * Trasladar algo al depósito donde ya está es un movimiento que no
     * mueve nada, y ensucia la historia.
     */
    public function test_rechaza_un_traslado_al_mismo_deposito(): void
    {
        $serie = $this->recibir('GS140-0001');

        $this->expectException(MovimientoInvalido::class);
        $this->expectExceptionMessageMatches('/ya está en/');

        $this->mover($serie, EstadoSerie::EnStock, MotivoMovimiento::Traslado, deposito: $this->central);
    }

    public function test_el_stock_disponible_sale_de_las_series(): void
    {
        $this->recibir('GS140-0001');
        $this->recibir('GS140-0002');
        $tercera = $this->recibir('GS140-0003');

        $this->mover($tercera, EstadoSerie::Reservada, MotivoMovimiento::Reserva);

        $this->assertSame(3, $this->robot->series()->enCasa()->count());
        $this->assertSame(2, $this->robot->series()->disponibles()->count());
    }

    public function test_la_historia_de_la_serie_se_puede_leer_entera(): void
    {
        $serie = $this->recibir('GS140-0001');
        $cliente = Tercero::factory()->create();
        $serie = $this->mover($serie, EstadoSerie::Entregada, MotivoMovimiento::Entrega, tercero: $cliente);

        $historia = $serie->movimientos()->orderBy('id')->get()
            ->map(fn (MovimientoStock $m): string => $m->motivo->etiqueta())
            ->all();

        $this->assertSame(['Recepción', 'Entrega'], $historia);
    }

    /**
     * La garantía corre desde la entrega, con los meses del producto.
     */
    public function test_la_garantia_arranca_al_entregar(): void
    {
        $serie = $this->recibir('GS140-0001');
        $this->assertNull($serie->garantia_hasta);

        $serie = $this->mover(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: Tercero::factory()->create(),
            fecha: CarbonImmutable::parse('2026-03-05'),
        );

        $this->assertSame('2027-03-05', $serie->garantia_hasta?->toDateString());
        $this->assertSame('2026-03-05', $serie->entregada_el?->toDateString());
    }

    /**
     * Devolver una unidad reparada no estira la garantía. Si la reiniciara,
     * un equipo que entra al taller cada diez meses quedaría cubierto para
     * siempre, y eso no es lo que se vendió.
     */
    public function test_volver_del_taller_no_reinicia_la_garantia(): void
    {
        $cliente = Tercero::factory()->create();
        $serie = $this->recibir('GS140-0001');

        $serie = $this->mover(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: $cliente,
            fecha: CarbonImmutable::parse('2026-03-05'),
        );

        $serie = $this->mover(
            $serie,
            EstadoSerie::EnServicio,
            MotivoMovimiento::IngresoPorServicio,
            deposito: $this->taller,
            fecha: CarbonImmutable::parse('2026-11-02'),
        );

        $serie = $this->mover(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Devolucion,
            tercero: $cliente,
            fecha: CarbonImmutable::parse('2026-11-20'),
        );

        $this->assertSame('2027-03-05', $serie->garantia_hasta?->toDateString());
        $this->assertSame('2026-03-05', $serie->entregada_el?->toDateString());
    }

    /**
     * Un producto sin meses de garantía no recibe una por las dudas.
     */
    public function test_sin_meses_cargados_no_hay_garantia(): void
    {
        $sinGarantia = Producto::factory()->conSerie(garantiaMeses: 0)->create(['codigo' => 'SIN-GAR']);
        $serie = app(RecibirSerie::class)->handle($sinGarantia, '0001', $this->central);

        $serie = $this->mover(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: Tercero::factory()->create(),
        );

        $this->assertNull($serie->garantia_hasta);
        $this->assertFalse($serie->enGarantia());
    }

    private function recibir(string $numero): Serie
    {
        return app(RecibirSerie::class)->handle($this->robot, $numero, $this->central);
    }

    private function entregada(string $numero): Serie
    {
        $serie = $this->recibir($numero);

        return $this->mover(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: Tercero::factory()->create(),
        );
    }

    private function mover(
        Serie $serie,
        EstadoSerie $estado,
        MotivoMovimiento $motivo,
        ?Deposito $deposito = null,
        ?Tercero $tercero = null,
        ?CarbonImmutable $fecha = null,
    ): Serie {
        return app(MoverSerie::class)->handle($serie, $estado, $motivo, $deposito, $tercero, $fecha);
    }
}
