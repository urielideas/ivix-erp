<?php

namespace Tests\Feature;

use App\Dominio\Compras\Acciones\RegistrarFacturaDeCompra;
use App\Dominio\Compras\RenglonComprado;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Tesoreria\Acciones\RegistrarPago;
use App\Dominio\Tesoreria\Excepciones\PagoInvalido;
use App\Dominio\Tesoreria\ImputacionDeCompra;
use App\Dominio\Tesoreria\MedioDePago;
use App\Dominio\Tesoreria\PagoEntregado;
use App\Dominio\Tesoreria\Retencion;
use App\Dominio\Tesoreria\TipoCuenta;
use App\Dominio\Tesoreria\TipoRetencion;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Compras\FacturaCompra;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\CuentaTesoreria;
use App\Models\Tesoreria\Pago;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El pago a proveedores.
 *
 * Es la contraparte de los cobros, pero no es su espejo: al pagar, IVIX
 * actúa como agente de retención. Lo que el proveedor cancela y lo que
 * efectivamente se lleva son dos números distintos, y la diferencia es
 * plata que hay que depositarle a ARCA.
 */
class PagosTest extends TestCase
{
    use RefreshDatabase;

    private Tercero $proveedor;

    private CuentaTesoreria $banco;

    private PlanCuenta $gasto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
        Ejercicio::factory()->abierto()->delAnio(2026)->create();

        $this->proveedor = Tercero::factory()->create([
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'razon_social' => 'Taller Mecánico Rivadavia S.R.L.',
        ]);

        $this->gasto = PlanCuenta::query()->where('codigo', '5.3.03.004')->firstOrFail();

        $this->banco = CuentaTesoreria::query()->create([
            'codigo' => 'BCO-ARS',
            'nombre' => 'Banco cuenta corriente en pesos',
            'tipo' => TipoCuenta::Banco,
            'moneda' => Moneda::Ars->value,
            'cuenta_contable_id' => PlanCuenta::query()->where('codigo', '1.1.01.010')->firstOrFail()->id,
            'activa' => true,
        ]);
    }

    public function test_un_pago_baja_la_deuda_y_saca_la_plata(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar([ImputacionDeCompra::total($factura)], '121000.00');

        $this->assertSame(12100000, $pago->entregadoMonto()->centavos());
        $this->assertTrue($factura->refresh()->estaCancelada());
        $this->assertSame(0, $factura->saldo()->centavos());
    }

    public function test_el_asiento_del_pago_cuadra(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar([ImputacionDeCompra::total($factura)], '121000.00');

        $asiento = $pago->asiento;

        $this->assertInstanceOf(Asiento::class, $asiento);
        $this->assertTrue($asiento->estaBalanceado());

        $porNombre = $this->porNombre($asiento);

        $this->assertArrayHasKey('Proveedores locales', $porNombre);
        $this->assertArrayHasKey('Banco cuenta corriente en pesos', $porNombre);
    }

    /**
     * La deuda baja por el total facturado, no por lo que sale del banco.
     *
     * Si bajara solo por lo entregado, el proveedor seguiría figurando como
     * acreedor por la retención, que es plata que ya no es de él.
     */
    public function test_la_retencion_cancela_deuda_sin_salir_del_banco(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar(
            [ImputacionDeCompra::total($factura)],
            '115000.00',
            [Retencion::de(TipoRetencion::Ganancias, Monto::de('6000.00', Moneda::Ars))],
        );

        $this->assertTrue($factura->refresh()->estaCancelada());
        $this->assertSame(11500000, $pago->entregadoMonto()->centavos());
        $this->assertSame(600000, $pago->retenidoMonto()->centavos());

        $porNombre = $this->porNombre($pago->asiento);

        $this->assertSame(12100000, $porNombre['Proveedores locales']);
        $this->assertSame(11500000, $porNombre['Banco cuenta corriente en pesos']);
    }

    /**
     * Lo retenido es de ARCA, no de IVIX: queda como deuda hasta depositarlo.
     */
    public function test_lo_retenido_queda_como_deuda_con_el_fisco(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar(
            [ImputacionDeCompra::total($factura)],
            '115000.00',
            [Retencion::de(TipoRetencion::Ganancias, Monto::de('6000.00', Moneda::Ars))],
        );

        $porNombre = $this->porNombre($pago->asiento);

        $this->assertArrayHasKey('Retenciones a depositar - Ganancias', $porNombre);
        $this->assertSame(600000, $porNombre['Retenciones a depositar - Ganancias']);
    }

    public function test_cada_tipo_de_retencion_va_a_su_cuenta(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar(
            [ImputacionDeCompra::total($factura)],
            '109000.00',
            [
                Retencion::de(TipoRetencion::Ganancias, Monto::de('6000.00', Moneda::Ars)),
                Retencion::de(TipoRetencion::Iva, Monto::de('4000.00', Moneda::Ars)),
                Retencion::de(TipoRetencion::Suss, Monto::de('2000.00', Moneda::Ars)),
            ],
        );

        $porNombre = $this->porNombre($pago->asiento);

        $this->assertSame(600000, $porNombre['Retenciones a depositar - Ganancias']);
        $this->assertSame(400000, $porNombre['Retenciones a depositar - IVA']);
        $this->assertSame(200000, $porNombre['Retenciones a depositar - SUSS']);
    }

    /**
     * Pagar de más no es un gasto: es plata de IVIX en poder del proveedor.
     */
    public function test_lo_que_sobra_queda_como_anticipo(): void
    {
        $factura = $this->factura('100000.00');

        $pago = $this->pagar([ImputacionDeCompra::total($factura)], '150000.00');

        $porNombre = $this->porNombre($pago->asiento);

        $this->assertSame(2900000, $porNombre['Anticipos a proveedores']);
    }

    public function test_no_se_puede_imputar_mas_de_lo_que_se_debe(): void
    {
        $factura = $this->factura('100000.00');

        $this->expectException(PagoInvalido::class);
        $this->expectExceptionMessageMatches('/debe/');

        $this->pagar(
            [ImputacionDeCompra::de($factura, Monto::de('200000.00', Moneda::Ars))],
            '200000.00',
        );
    }

    /**
     * Dos imputaciones que por separado entran, pero juntas no.
     */
    public function test_las_imputaciones_a_la_misma_factura_se_acumulan(): void
    {
        $factura = $this->factura('100000.00');

        $this->expectException(PagoInvalido::class);

        $this->pagar(
            [
                ImputacionDeCompra::de($factura, Monto::de('70000.00', Moneda::Ars)),
                ImputacionDeCompra::de($factura, Monto::de('70000.00', Moneda::Ars)),
            ],
            '140000.00',
        );
    }

    public function test_no_se_puede_pagar_la_factura_de_otro_proveedor(): void
    {
        $otro = Tercero::factory()->create([
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'razon_social' => 'Otro proveedor S.A.',
        ]);

        $factura = $this->factura('100000.00', $otro);

        $this->expectException(PagoInvalido::class);
        $this->expectExceptionMessageMatches('/otro proveedor/i');

        $this->pagar([ImputacionDeCompra::total($factura)], '121000.00');
    }

    public function test_no_se_puede_pagar_dos_veces_la_misma_factura(): void
    {
        $factura = $this->factura('100000.00');

        $this->pagar([ImputacionDeCompra::total($factura)], '121000.00');

        $this->expectException(PagoInvalido::class);
        $this->expectExceptionMessageMatches('/cancelad/i');

        $this->pagar([ImputacionDeCompra::total($factura->refresh())], '121000.00');
    }

    /**
     * Lo imputado no puede superar lo que sale más lo retenido.
     *
     * Si pudiera, se cancelaría deuda con plata que nunca existió.
     */
    public function test_no_se_puede_cancelar_mas_de_lo_que_salio(): void
    {
        $factura = $this->factura('100000.00');

        $this->expectException(PagoInvalido::class);
        $this->expectExceptionMessageMatches('/no (salió|salio)/i');

        $this->pagar([ImputacionDeCompra::total($factura)], '50000.00');
    }

    public function test_un_pago_sin_salida_de_plata_se_rechaza(): void
    {
        $this->factura('100000.00');

        $this->expectException(PagoInvalido::class);

        app(RegistrarPago::class)->handle(
            proveedor: $this->proveedor,
            fecha: CarbonImmutable::today(),
            pagos: [],
        );
    }

    public function test_un_importe_negativo_se_rechaza(): void
    {
        $this->expectException(PagoInvalido::class);

        $this->pagar([], '-1000.00');
    }

    public function test_una_cuenta_sin_imputacion_contable_se_rechaza(): void
    {
        $suelta = CuentaTesoreria::query()->create([
            'codigo' => 'SUELTA',
            'nombre' => 'Caja sin cuenta contable',
            'tipo' => TipoCuenta::Caja,
            'moneda' => Moneda::Ars->value,
            'cuenta_contable_id' => null,
            'activa' => true,
        ]);

        $this->expectException(PagoInvalido::class);
        $this->expectExceptionMessageMatches('/contable/i');

        app(RegistrarPago::class)->handle(
            proveedor: $this->proveedor,
            fecha: CarbonImmutable::today(),
            pagos: [PagoEntregado::de($suelta, Monto::de('1000.00', Moneda::Ars), MedioDePago::Efectivo)],
        );
    }

    public function test_el_pago_se_numera_solo(): void
    {
        $primero = $this->pagar([], '1000.00');
        $segundo = $this->pagar([], '2000.00');

        $this->assertSame(1, $primero->numero);
        $this->assertSame(2, $segundo->numero);
        $this->assertSame('Orden de pago 00000001', $primero->escrito());
    }

    public function test_si_falla_no_queda_nada(): void
    {
        $factura = $this->factura('100000.00');

        $antes = Pago::query()->count();
        $asientosAntes = Asiento::query()->count();

        try {
            $this->pagar(
                [ImputacionDeCompra::de($factura, Monto::de('500000.00', Moneda::Ars))],
                '500000.00',
            );
        } catch (PagoInvalido) {
            // Es lo que se espera.
        }

        $this->assertSame($antes, Pago::query()->count());
        $this->assertSame($asientosAntes, Asiento::query()->count());
    }

    /**
     * @param  list<ImputacionDeCompra>  $imputaciones
     * @param  list<Retencion>  $retenciones
     */
    private function pagar(array $imputaciones, string $sale, array $retenciones = []): Pago
    {
        return app(RegistrarPago::class)->handle(
            proveedor: $this->proveedor,
            fecha: CarbonImmutable::today(),
            pagos: [PagoEntregado::de(
                $this->banco,
                Monto::de($sale, Moneda::Ars),
                MedioDePago::Transferencia,
                'TRF-00001',
            )],
            imputaciones: $imputaciones,
            retenciones: $retenciones,
        );
    }

    private function factura(string $neto, ?Tercero $proveedor = null): FacturaCompra
    {
        return app(RegistrarFacturaDeCompra::class)->handle(
            tipo: TipoComprobante::Factura,
            proveedor: $proveedor ?? $this->proveedor,
            letra: LetraComprobante::A,
            puntoVenta: '0004',
            numero: random_int(1, 999999),
            fecha: CarbonImmutable::today(),
            renglones: [
                new RenglonComprado(
                    cantidad: '1',
                    precioUnitario: Monto::de($neto, Moneda::Ars),
                    alicuota: AlicuotaIva::Veintiuno,
                    producto: null,
                    cuenta: $this->gasto,
                    detalle: 'Servicio',
                ),
            ],
        );
    }

    /**
     * @return array<string, int>
     */
    private function porNombre(Asiento $asiento): array
    {
        $porNombre = [];

        foreach ($asiento->renglones()->with('cuenta')->get() as $renglon) {
            $porNombre[$renglon->cuenta->nombre] = $renglon->importe($asiento->moneda)->centavos();
        }

        return $porNombre;
    }
}
