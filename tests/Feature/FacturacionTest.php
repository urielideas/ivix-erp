<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Ventas\Acciones\EmitirComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\Excepciones\ComprobanteInvalido;
use App\Dominio\Ventas\RenglonFacturado;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use App\Models\Terceros\Tercero;
use App\Models\Ventas\Comprobante;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La emisión de comprobantes de venta.
 */
class FacturacionTest extends TestCase
{
    use RefreshDatabase;

    private PuntoVenta $puntoVenta;

    private Producto $robot;

    private Deposito $central;

    private Ejercicio $ejercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);

        $empresa = Empresa::query()->create([
            'razon_social' => 'IVIX Robotics S.A.',
            'cuit' => '30712345671',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'entorno_arca' => 'homologacion',
        ]);

        $this->puntoVenta = $empresa->puntosVenta()->create([
            'numero' => 1,
            'descripcion' => 'Casa central',
            'modalidad' => 'electronico',
            'activo' => true,
        ]);

        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
        $this->central = Deposito::factory()->create(['codigo' => 'CENTRAL']);
        $this->robot = Producto::factory()->conSerie()->create([
            'codigo' => 'GS140',
            'cuenta_venta_id' => $this->cuenta('4.1.01.001'),
            'cuenta_costo_id' => $this->cuenta('5.1.01.001'),
            'cuenta_stock_id' => $this->cuenta('1.1.04.001'),
        ]);
    }

    /**
     * La letra la decide la condición de IVA de las dos partes, nunca quien
     * factura.
     */
    public function test_a_un_responsable_inscripto_le_corresponde_la_a(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ResponsableInscripto));

        $this->assertSame(LetraComprobante::A, $comprobante->letra);
    }

    public function test_a_un_consumidor_final_le_corresponde_la_b(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ConsumidorFinal));

        $this->assertSame(LetraComprobante::B, $comprobante->letra);
    }

    public function test_a_un_cliente_del_exterior_le_corresponde_la_e(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ClienteDelExterior));

        $this->assertSame(LetraComprobante::E, $comprobante->letra);
    }

    /**
     * La numeración es correlativa por punto de venta, tipo y letra: son
     * series distintas y ARCA las lleva por separado.
     */
    public function test_la_numeracion_es_correlativa_por_punto_de_venta_tipo_y_letra(): void
    {
        $inscripto = $this->cliente(CondicionIva::ResponsableInscripto);
        $final = $this->cliente(CondicionIva::ConsumidorFinal, 'B');

        $primeraA = $this->facturar($inscripto);
        $segundaA = $this->facturar($inscripto);
        $primeraB = $this->facturar($final);

        $this->assertSame(1, $primeraA->numero);
        $this->assertSame(2, $segundaA->numero);
        $this->assertSame(1, $primeraB->numero, 'La B lleva su propia numeración.');
    }

    public function test_el_comprobante_se_escribe_como_lo_espera_cualquiera(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ResponsableInscripto));

        $this->assertSame('Factura A 0001-00000001', $comprobante->escrito());
    }

    /**
     * Los totales guardados son los que calculó el dominio. Si se guardaran
     * aparte podrían quedar distintos del detalle, y entonces el
     * comprobante diría una cosa y los renglones otra.
     */
    public function test_los_totales_guardados_coinciden_con_los_renglones(): void
    {
        $comprobante = $this->facturar(
            $this->cliente(CondicionIva::ResponsableInscripto),
            [
                $this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno),
                $this->renglon('2', '150000.00', AlicuotaIva::Veintiuno),
            ],
        );

        $this->assertSame(830000000, $comprobante->netoMonto()->centavos());
        $this->assertSame(174300000, $comprobante->ivaMonto()->centavos());
        $this->assertSame(1004300000, $comprobante->totalMonto()->centavos());

        $sumaRenglones = 0;

        foreach ($comprobante->renglones as $renglon) {
            $sumaRenglones += $renglon->neto;
        }

        $this->assertSame($comprobante->netoMonto()->centavos(), $sumaRenglones);
    }

    public function test_guarda_el_iva_discriminado_por_alicuota(): void
    {
        $comprobante = $this->facturar(
            $this->cliente(CondicionIva::ResponsableInscripto),
            [
                $this->renglon('1', '100000.00', AlicuotaIva::Veintiuno),
                $this->renglon('1', '50000.00', AlicuotaIva::DiezYMedio),
            ],
        );

        $this->assertCount(2, $comprobante->alicuotas);
        $this->assertSame(
            $comprobante->ivaMonto()->centavos(),
            $comprobante->alicuotas->sum('iva'),
        );
    }

    /**
     * Facturar un equipo lo saca del stock y lo pone en poder del cliente.
     * Si se pudieran hacer por separado habría equipos facturados que
     * siguen figurando disponibles para vender.
     */
    public function test_facturar_una_serie_la_entrega_al_cliente(): void
    {
        $cliente = $this->cliente(CondicionIva::ResponsableInscripto);
        $serie = $this->enStock('GS140-0001');

        $comprobante = $this->facturar($cliente, [
            $this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno, $serie),
        ]);

        $serie = $serie->fresh();

        $this->assertSame(EstadoSerie::Entregada, $serie->estado);
        $this->assertSame($cliente->id, $serie->tercero_id);
        $this->assertNull($serie->deposito_id);
        $this->assertNotNull($serie->garantia_hasta, 'La garantía arranca al facturar.');

        $ultimo = $serie->ultimoMovimiento();
        $this->assertSame(MotivoMovimiento::Entrega, $ultimo->motivo);
        $this->assertSame(Comprobante::class, $ultimo->origen_type);
        $this->assertSame($comprobante->id, $ultimo->origen_id);
    }

    public function test_no_se_puede_facturar_una_serie_que_no_esta_disponible(): void
    {
        $serie = $this->enStock('GS140-0001');
        app(MoverSerie::class)->handle(
            $serie,
            EstadoSerie::Entregada,
            MotivoMovimiento::Entrega,
            tercero: $this->cliente(CondicionIva::ConsumidorFinal, 'X'),
        );

        $this->expectException(ComprobanteInvalido::class);
        $this->expectExceptionMessageMatches('/no está disponible/');

        $this->facturar($this->cliente(CondicionIva::ResponsableInscripto), [
            $this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno, $serie->fresh()),
        ]);
    }

    public function test_rechaza_un_comprobante_sin_renglones(): void
    {
        $this->expectException(ComprobanteInvalido::class);
        $this->expectExceptionMessageMatches('/sin renglones/');

        $this->facturar($this->cliente(CondicionIva::ResponsableInscripto), []);
    }

    public function test_rechaza_una_cantidad_que_no_es_positiva(): void
    {
        $this->expectException(ComprobanteInvalido::class);
        $this->expectExceptionMessageMatches('/cantidad/');

        $this->facturar($this->cliente(CondicionIva::ResponsableInscripto), [
            $this->renglon('0', '8000000.00', AlicuotaIva::Veintiuno),
        ]);
    }

    /**
     * Mientras no haya certificado de ARCA, lo que se emite no tiene validez
     * fiscal, y el comprobante tiene que decirlo: un papel que parece una
     * factura y no lo es trae un problema más grande que no tener el papel.
     */
    public function test_sin_certificado_el_comprobante_queda_marcado_como_prueba(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ResponsableInscripto));

        $this->assertFalse($comprobante->es_fiscal);
        $this->assertNull($comprobante->cae);
        $this->assertStringContainsString('prueba', mb_strtolower($comprobante->advertencia() ?? ''));
    }

    /**
     * El comprobante genera su asiento, y el asiento cuadra.
     */
    public function test_la_factura_genera_su_asiento(): void
    {
        $comprobante = $this->facturar(
            $this->cliente(CondicionIva::ResponsableInscripto),
            [$this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno)],
        );

        $asiento = $comprobante->asiento;

        $this->assertNotNull($asiento);
        $this->assertTrue($asiento->estaRegistrado());
        $this->assertSame($asiento->totalDebe()->centavos(), $asiento->totalHaber()->centavos());
        $this->assertSame($comprobante->totalMonto()->centavos(), $asiento->totalDebe()->centavos());
        $this->assertSame(Comprobante::class, $asiento->origen_type);
    }

    /**
     * El asiento carga al cliente el total e imputa el neto a ventas y el
     * IVA a su cuenta: si el neto fuera al debe del cliente sin el IVA, la
     * cuenta corriente no coincidiría con lo que se le reclama.
     */
    public function test_el_asiento_imputa_el_neto_el_iva_y_la_cuenta_del_cliente(): void
    {
        $comprobante = $this->facturar(
            $this->cliente(CondicionIva::ResponsableInscripto),
            [$this->renglon('1', '100000.00', AlicuotaIva::Veintiuno)],
        );

        // Por nombre de cuenta y no solo por código: un código correcto
        // apuntando a la cuenta equivocada deja el asiento cuadrado y la
        // posición de IVA mal, que es el error que no se ve.
        $porNombre = $comprobante->asiento->renglones
            ->mapWithKeys(fn ($r): array => [$r->cuenta->nombre => [$r->debe, $r->haber]]);

        $this->assertSame([12100000, 0], $porNombre['Deudores por ventas'] ?? null);
        $this->assertSame([0, 10000000], $porNombre['Ventas de equipos'] ?? null);
        $this->assertSame([0, 2100000], $porNombre['IVA débito fiscal'] ?? null);

        // Y que no se haya colado nada más.
        $this->assertCount(3, $porNombre);
    }

    /**
     * Un comprobante emitido no se toca: si está mal, se corrige con una
     * nota de crédito.
     */
    public function test_un_comprobante_emitido_no_se_puede_modificar(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ResponsableInscripto));

        $this->assertTrue($comprobante->estaEmitido());
        $this->assertFalse($comprobante->sePuedeEditar());
    }

    /**
     * Si falla cualquier parte, no queda nada: ni el comprobante, ni el
     * asiento, ni la serie movida.
     */
    public function test_si_falla_no_queda_nada(): void
    {
        $serie = $this->enStock('GS140-0001');

        try {
            $this->facturar($this->cliente(CondicionIva::ResponsableInscripto), [
                $this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno, $serie),
                $this->renglon('0', '1.00', AlicuotaIva::Veintiuno),
            ]);
        } catch (ComprobanteInvalido) {
            // Es el fallo que se está probando.
        }

        $this->assertSame(0, Comprobante::query()->count());
        $this->assertSame(EstadoSerie::EnStock, $serie->fresh()->estado);
        $this->assertSame(1, $serie->fresh()->movimientos()->count());
    }

    /**
     * Volcado a array, el comprobante tiene que dar solo datos simples.
     *
     * Parece de trámite y no lo es. La pantalla que lo muestra guarda el
     * registro en el estado de Livewire, y Livewire solo serializa tipos
     * simples: un accesor que devuelve un objeto encima de una columna hace
     * que `toArray()` entregue ese objeto, y la ficha tira 500 con toda la
     * suite en verde.
     *
     * Por eso los importes se leen con un método --`netoMonto()`-- y no
     * pisando la columna.
     */
    public function test_volcado_a_array_el_comprobante_da_solo_datos_simples(): void
    {
        $comprobante = $this->facturar($this->cliente(CondicionIva::ResponsableInscripto));

        // Las relaciones cargadas salen como arrays anidados y eso está
        // bien; lo que tiene que ser simple es cada campo propio.
        foreach ($comprobante->attributesToArray() as $campo => $valor) {
            $this->assertTrue(
                $valor === null || is_scalar($valor),
                "El campo «{$campo}» no es un dato simple: no sobrevive a Livewire.",
            );
        }

        $this->assertNotEmpty($comprobante->toJson());
    }

    private function cuenta(string $codigo): ?int
    {
        return PlanCuenta::query()->where('codigo', $codigo)->value('id');
    }

    private function cliente(CondicionIva $condicion, string $sufijo = 'A'): Tercero
    {
        return Tercero::factory()->create([
            'condicion_iva' => $condicion,
            'razon_social' => 'Cliente '.$condicion->name.' '.$sufijo,
        ]);
    }

    private function enStock(string $numero): Serie
    {
        return app(RecibirSerie::class)->handle($this->robot, $numero, $this->central);
    }

    private function renglon(
        string $cantidad,
        string $precio,
        AlicuotaIva $alicuota,
        ?Serie $serie = null,
    ): RenglonFacturado {
        return new RenglonFacturado(
            cantidad: $cantidad,
            precioUnitario: Monto::de($precio, Moneda::Ars),
            alicuota: $alicuota,
            producto: $this->robot,
            serie: $serie,
        );
    }

    /**
     * @param  list<RenglonFacturado>|null  $renglones
     */
    private function facturar(Tercero $cliente, ?array $renglones = null): Comprobante
    {
        return app(EmitirComprobante::class)->handle(
            tipo: TipoComprobante::Factura,
            puntoVenta: $this->puntoVenta,
            cliente: $cliente,
            renglones: $renglones ?? [$this->renglon('1', '8000000.00', AlicuotaIva::Veintiuno)],
            fecha: CarbonImmutable::parse('2026-05-10'),
        );
    }
}
