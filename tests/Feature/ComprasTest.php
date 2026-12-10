<?php

namespace Tests\Feature;

use App\Dominio\Compras\Acciones\RegistrarFacturaDeCompra;
use App\Dominio\Compras\Excepciones\CompraInvalida;
use App\Dominio\Compras\Percepcion;
use App\Dominio\Compras\RenglonComprado;
use App\Dominio\Compras\TipoPercepcion;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Compras\FacturaCompra;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Las facturas de los proveedores.
 *
 * La diferencia de fondo con las ventas: el número no lo pone IVIX, lo pone
 * el proveedor. Así que acá el control no es numerar bien, es no cargar dos
 * veces la misma factura.
 */
class ComprasTest extends TestCase
{
    use RefreshDatabase;

    private Tercero $proveedor;

    private Producto $repuesto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
        Ejercicio::factory()->abierto()->delAnio(2026)->create();

        $this->proveedor = Tercero::factory()->create([
            'razon_social' => 'Repuestos Industriales S.A.',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
        ]);

        $this->repuesto = Producto::factory()->create([
            'codigo' => 'CEP-GS140',
            'cuenta_stock_id' => $this->cuenta('1.1.04.002'),
            'cuenta_costo_id' => $this->cuenta('5.1.01.002'),
        ]);
    }

    public function test_registra_una_factura_del_proveedor(): void
    {
        $factura = $this->registrar();

        $this->assertSame('0003', $factura->punto_venta);
        $this->assertSame(145, $factura->numero);
        $this->assertSame(LetraComprobante::A, $factura->letra);
        $this->assertSame($this->proveedor->id, $factura->tercero_id);
    }

    public function test_se_escribe_como_lo_espera_cualquiera(): void
    {
        $this->assertSame('Factura A 0003-00000145', $this->registrar()->escrito());
    }

    /**
     * El control que justifica el módulo: la misma factura dos veces es
     * pagarle dos veces al proveedor y computar el IVA dos veces.
     */
    public function test_no_se_puede_cargar_dos_veces_la_misma_factura(): void
    {
        $this->registrar();

        $this->expectException(CompraInvalida::class);
        $this->expectExceptionMessageMatches('/ya está cargada/');

        $this->registrar();
    }

    /**
     * El mismo número de otro proveedor es otra factura: los proveedores no
     * se ponen de acuerdo para numerar.
     */
    public function test_el_mismo_numero_de_otro_proveedor_si_entra(): void
    {
        $this->registrar();

        $otro = Tercero::factory()->create(['condicion_iva' => CondicionIva::ResponsableInscripto]);

        $factura = $this->registrar(proveedor: $otro);

        $this->assertSame(145, $factura->numero);
    }

    /**
     * Y la misma numeración con otra letra también: son series separadas.
     */
    public function test_el_mismo_numero_con_otra_letra_si_entra(): void
    {
        $this->registrar();

        $factura = $this->registrar(letra: LetraComprobante::B);

        $this->assertSame(145, $factura->numero);
    }

    public function test_los_totales_salen_de_los_renglones(): void
    {
        $factura = $this->registrar(renglones: [
            $this->renglon('10', '14500.00', AlicuotaIva::Veintiuno),
            $this->renglon('1', '30000.00', AlicuotaIva::DiezYMedio),
        ]);

        $this->assertSame(17500000, $factura->neto);
        $this->assertSame(3360000, $factura->iva);
        $this->assertSame(20860000, $factura->total);
    }

    /**
     * El IVA de una compra es crédito fiscal: es plata que IVIX le adelantó
     * a ARCA y que descuenta del IVA que debe.
     */
    public function test_el_iva_de_la_compra_va_a_credito_fiscal(): void
    {
        $factura = $this->registrar();

        $porNombre = $this->porNombre($factura);

        $this->assertSame([3045000, 0], $porNombre['IVA crédito fiscal'] ?? null);
    }

    public function test_el_asiento_carga_al_proveedor_el_total(): void
    {
        $factura = $this->registrar();

        $porNombre = $this->porNombre($factura);

        $this->assertSame([0, 17545000], $porNombre['Proveedores locales'] ?? null);
        $this->assertSame([14500000, 0], $porNombre['Repuestos y accesorios'] ?? null);
        $this->assertTrue($factura->asiento->estaRegistrado());
    }

    /**
     * Lo que se le debe a un proveedor del exterior va a su propia cuenta.
     *
     * No es un detalle de prolijidad: esa deuda está en otra moneda, así que
     * la mueve el tipo de cambio y se informa aparte. Mezclarla con la
     * local esconde la exposición.
     */
    public function test_la_deuda_con_el_exterior_va_a_su_propia_cuenta(): void
    {
        $gausium = Tercero::factory()->create([
            'razon_social' => 'Gausium Robotics Co., Ltd.',
            'condicion_iva' => CondicionIva::ProveedorDelExterior,
        ]);

        $factura = $this->registrar(proveedor: $gausium, letra: LetraComprobante::E);

        $porNombre = $this->porNombre($factura);

        $this->assertArrayHasKey('Proveedores del exterior', $porNombre->all());
        $this->assertArrayNotHasKey('Proveedores locales', $porNombre->all());
    }

    public function test_el_asiento_de_la_compra_cuadra(): void
    {
        $asiento = $this->registrar()->asiento;

        $this->assertSame($asiento->totalDebe()->centavos(), $asiento->totalHaber()->centavos());
    }

    /**
     * Las percepciones que le cobran a IVIX no son un gasto: son pagos a
     * cuenta de impuestos propios, así que van al activo. Contabilizarlas
     * como gasto sería regalar plata que se puede descontar.
     */
    public function test_las_percepciones_van_al_activo_y_no_a_gasto(): void
    {
        $factura = $this->registrar(percepciones: [
            Percepcion::de(TipoPercepcion::Iva, Monto::de('450.00', Moneda::Ars)),
            Percepcion::de(TipoPercepcion::Iibb, Monto::de('530.00', Moneda::Ars)),
        ]);

        $porNombre = $this->porNombre($factura);

        $this->assertSame([45000, 0], $porNombre['Percepciones de IVA sufridas'] ?? null);
        $this->assertSame([53000, 0], $porNombre['Percepciones de IIBB sufridas'] ?? null);
    }

    /**
     * Y suman al total: lo que se le debe al proveedor es lo que dice el
     * papel, percepciones incluidas. Si no sumaran, el asiento diría una
     * cosa y el pago otra.
     */
    public function test_las_percepciones_suman_al_total(): void
    {
        $factura = $this->registrar(percepciones: [
            Percepcion::de(TipoPercepcion::Iva, Monto::de('450.00', Moneda::Ars)),
        ]);

        $this->assertSame(17590000, $factura->total);
        $this->assertSame([0, 17590000], $this->porNombre($factura)['Proveedores locales'] ?? null);
    }

    public function test_rechaza_una_factura_sin_renglones(): void
    {
        $this->expectException(CompraInvalida::class);
        $this->expectExceptionMessageMatches('/sin renglones/');

        $this->registrar(renglones: []);
    }

    public function test_rechaza_un_numero_que_no_es_positivo(): void
    {
        $this->expectException(CompraInvalida::class);
        $this->expectExceptionMessageMatches('/número/');

        $this->registrar(numero: 0);
    }

    /**
     * Una factura con fecha futura no existe todavía; casi siempre es un
     * año mal tipeado.
     */
    public function test_rechaza_una_factura_con_fecha_futura(): void
    {
        $this->expectException(CompraInvalida::class);
        $this->expectExceptionMessageMatches('/todavía no/');

        $this->registrar(fecha: CarbonImmutable::today()->addDays(2));
    }

    /**
     * Sin cuenta donde imputar el renglón no se puede armar el asiento, y
     * un gasto sin cuenta es un gasto que nadie ve.
     */
    public function test_rechaza_un_renglon_sin_cuenta(): void
    {
        $sinCuenta = Producto::factory()->create([
            'codigo' => 'SINCTA',
            'cuenta_stock_id' => null,
            'cuenta_costo_id' => null,
        ]);

        $this->expectException(CompraInvalida::class);
        $this->expectExceptionMessageMatches('/SINCTA/');

        $this->registrar(renglones: [
            new RenglonComprado(
                cantidad: '1',
                precioUnitario: Monto::de('100.00', Moneda::Ars),
                alicuota: AlicuotaIva::Veintiuno,
                producto: $sinCuenta,
            ),
        ]);
    }

    public function test_si_falla_no_queda_nada(): void
    {
        try {
            $this->registrar(numero: 0);
        } catch (CompraInvalida) {
            // Es el fallo que se está probando.
        }

        $this->assertSame(0, FacturaCompra::query()->count());
    }

    /**
     * @return Collection<string, array{int, int}>
     */
    private function porNombre(FacturaCompra $factura): Collection
    {
        return $factura->asiento->renglones
            ->mapWithKeys(fn ($r): array => [$r->cuenta->nombre => [$r->debe, $r->haber]]);
    }

    private function cuenta(string $codigo): ?int
    {
        return PlanCuenta::query()->where('codigo', $codigo)->value('id');
    }

    private function renglon(
        string $cantidad,
        string $precio,
        AlicuotaIva $alicuota,
    ): RenglonComprado {
        return new RenglonComprado(
            cantidad: $cantidad,
            precioUnitario: Monto::de($precio, Moneda::Ars),
            alicuota: $alicuota,
            producto: $this->repuesto,
        );
    }

    /**
     * @param  list<RenglonComprado>|null  $renglones
     * @param  list<Percepcion>  $percepciones
     */
    private function registrar(
        ?Tercero $proveedor = null,
        string $puntoVenta = '0003',
        int $numero = 145,
        LetraComprobante $letra = LetraComprobante::A,
        ?array $renglones = null,
        array $percepciones = [],
        ?CarbonImmutable $fecha = null,
    ): FacturaCompra {
        return app(RegistrarFacturaDeCompra::class)->handle(
            tipo: TipoComprobante::Factura,
            proveedor: $proveedor ?? $this->proveedor,
            letra: $letra,
            puntoVenta: $puntoVenta,
            numero: $numero,
            fecha: $fecha ?? CarbonImmutable::parse('2026-05-10'),
            renglones: $renglones ?? [$this->renglon('10', '14500.00', AlicuotaIva::Veintiuno)],
            percepciones: $percepciones,
        );
    }
}
