<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Tesoreria\Acciones\RegistrarCobro;
use App\Dominio\Tesoreria\Excepciones\CobroInvalido;
use App\Dominio\Tesoreria\Imputacion;
use App\Dominio\Tesoreria\MedioDePago;
use App\Dominio\Tesoreria\PagoRecibido;
use App\Dominio\Ventas\Acciones\EmitirComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\RenglonFacturado;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Inventario\Producto;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\Cobro;
use App\Models\Tesoreria\CuentaTesoreria;
use App\Models\Ventas\Comprobante;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El cobro de comprobantes.
 *
 * Sin esto la cuenta corriente de un cliente solo crece: el sistema factura
 * y nunca se entera de que le pagaron.
 */
class CobranzasTest extends TestCase
{
    use RefreshDatabase;

    private Tercero $cliente;

    private PuntoVenta $puntoVenta;

    private Producto $robot;

    private CuentaTesoreria $caja;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
        Ejercicio::factory()->abierto()->delAnio(2026)->create();

        $empresa = Empresa::query()->create([
            'razon_social' => 'IVIX Robotics S.A.',
            'cuit' => '30712345671',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'entorno_arca' => 'homologacion',
        ]);

        $this->puntoVenta = $empresa->puntosVenta()->create([
            'numero' => 1, 'descripcion' => 'Casa central',
            'modalidad' => 'electronico', 'activo' => true,
        ]);

        $this->cliente = Tercero::factory()->create([
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'razon_social' => 'Supermercados del Sur S.A.',
        ]);

        $this->robot = Producto::factory()->create([
            'codigo' => 'GS140',
            'precio_lista' => 100000_00,
            'cuenta_venta_id' => $this->cuentaId('4.1.01.001'),
        ]);

        $this->caja = CuentaTesoreria::query()->create([
            'codigo' => 'CAJA',
            'nombre' => 'Caja en pesos',
            'tipo' => 'caja',
            'moneda' => Moneda::Ars->value,
            'cuenta_contable_id' => $this->cuentaId('1.1.01.001'),
            'activa' => true,
        ]);
    }

    public function test_un_comprobante_recien_emitido_debe_todo(): void
    {
        $factura = $this->facturar();

        $this->assertSame(12100000, $factura->saldo()->centavos());
        $this->assertFalse($factura->estaCancelado());
    }

    public function test_cobrar_todo_deja_el_comprobante_cancelado(): void
    {
        $factura = $this->facturar();

        $this->cobrar($factura, '121000.00');

        $factura = $factura->fresh();
        $this->assertTrue($factura->saldo()->esCero());
        $this->assertTrue($factura->estaCancelado());
    }

    /**
     * Un pago parcial deja el resto debiéndose. Darlo por cancelado sería
     * perder plata sin que nadie se entere.
     */
    public function test_un_pago_parcial_deja_el_resto_debiendose(): void
    {
        $factura = $this->facturar();

        $this->cobrar($factura, '50000.00');

        $factura = $factura->fresh();
        $this->assertSame(7100000, $factura->saldo()->centavos());
        $this->assertFalse($factura->estaCancelado());
    }

    public function test_dos_pagos_parciales_lo_cancelan(): void
    {
        $factura = $this->facturar();

        $this->cobrar($factura, '50000.00');
        $this->cobrar($factura->fresh(), '71000.00');

        $this->assertTrue($factura->fresh()->estaCancelado());
    }

    /**
     * No se le puede imputar a un comprobante más de lo que debe: el saldo
     * quedaría negativo y la cuenta corriente mentiría.
     */
    public function test_no_se_puede_imputar_mas_de_lo_que_se_debe(): void
    {
        $factura = $this->facturar();

        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/debe/');

        $this->cobrar($factura, '200000.00');
    }

    public function test_no_se_puede_cobrar_un_comprobante_ya_cancelado(): void
    {
        $factura = $this->facturar();
        $this->cobrar($factura, '121000.00');

        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/ya está cancelado/');

        $this->cobrar($factura->fresh(), '1.00');
    }

    /**
     * Un recibo no puede imputarse a comprobantes de otro cliente: sería
     * cobrarle a uno la deuda de otro.
     */
    public function test_no_se_puede_imputar_a_un_comprobante_de_otro_cliente(): void
    {
        $factura = $this->facturar();
        $otro = Tercero::factory()->create(['condicion_iva' => CondicionIva::ConsumidorFinal]);

        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/otro cliente/');

        app(RegistrarCobro::class)->handle(
            cliente: $otro,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [$this->enCaja('121000.00')],
            imputaciones: [Imputacion::de($factura, Monto::de('121000.00', Moneda::Ars))],
        );
    }

    /**
     * Lo imputado no puede superar lo recibido: estaría cancelando deuda con
     * plata que no entró.
     */
    public function test_no_se_puede_imputar_mas_de_lo_que_entro(): void
    {
        $factura = $this->facturar();

        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/plata que no entró/');

        app(RegistrarCobro::class)->handle(
            cliente: $this->cliente,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [$this->enCaja('50000.00')],
            imputaciones: [Imputacion::de($factura, Monto::de('121000.00', Moneda::Ars))],
        );
    }

    public function test_rechaza_un_cobro_sin_plata(): void
    {
        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/sin ningún pago/');

        app(RegistrarCobro::class)->handle(
            cliente: $this->cliente,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [],
            imputaciones: [],
        );
    }

    public function test_rechaza_un_pago_que_no_es_positivo(): void
    {
        $this->expectException(CobroInvalido::class);
        $this->expectExceptionMessageMatches('/mayor que cero/');

        app(RegistrarCobro::class)->handle(
            cliente: $this->cliente,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [$this->enCaja('0.00')],
            imputaciones: [],
        );
    }

    /**
     * El asiento: entra plata a la caja y baja lo que el cliente debe.
     */
    public function test_el_cobro_genera_su_asiento(): void
    {
        $factura = $this->facturar();

        $cobro = $this->cobrar($factura, '121000.00');

        $asiento = $cobro->asiento;
        $this->assertNotNull($asiento);
        $this->assertSame($asiento->totalDebe()->centavos(), $asiento->totalHaber()->centavos());

        $porNombre = $asiento->renglones
            ->mapWithKeys(fn ($r): array => [$r->cuenta->nombre => [$r->debe, $r->haber]]);

        $this->assertSame([12100000, 0], $porNombre['Caja en pesos'] ?? null, 'Entra a la caja.');
        $this->assertSame([0, 12100000], $porNombre['Deudores por ventas'] ?? null, 'Baja lo que debe.');
    }

    /**
     * Lo que entra y no se imputa es un anticipo: el cliente pagó algo que
     * todavía no se le facturó, y eso es una deuda de IVIX, no un ingreso.
     */
    public function test_lo_que_entra_y_no_se_imputa_queda_como_anticipo(): void
    {
        $cobro = app(RegistrarCobro::class)->handle(
            cliente: $this->cliente,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [$this->enCaja('30000.00')],
            imputaciones: [],
        );

        $porNombre = $cobro->asiento->renglones
            ->mapWithKeys(fn ($r): array => [$r->cuenta->nombre => [$r->debe, $r->haber]]);

        $this->assertSame([3000000, 0], $porNombre['Caja en pesos'] ?? null);
        $this->assertSame([0, 3000000], $porNombre['Anticipos de clientes'] ?? null);
    }

    public function test_el_recibo_se_numera_correlativo(): void
    {
        $this->assertSame(1, $this->cobrar($this->facturar(), '1000.00')->numero);
        $this->assertSame(2, $this->cobrar($this->facturar(), '1000.00')->numero);
    }

    public function test_el_recibo_se_escribe_como_lo_espera_cualquiera(): void
    {
        $cobro = $this->cobrar($this->facturar(), '1000.00');

        $this->assertSame('Recibo 0001-00000001', $cobro->escrito());
    }

    /**
     * La deuda de un cliente es la suma de lo que no pagó. Es la respuesta a
     * «¿cuánto me debe?», que es la pregunta por la que existe el módulo.
     */
    public function test_la_cuenta_corriente_suma_lo_que_falta_cobrar(): void
    {
        $this->facturar();
        $segunda = $this->facturar();
        $this->cobrar($segunda, '121000.00');

        $this->assertSame(12100000, $this->cliente->fresh()->deuda()->centavos());
    }

    /**
     * Si falla algo, no queda nada: ni el recibo, ni el asiento, ni las
     * imputaciones a medio aplicar.
     */
    public function test_si_falla_no_queda_nada(): void
    {
        $factura = $this->facturar();

        try {
            app(RegistrarCobro::class)->handle(
                cliente: $this->cliente,
                fecha: CarbonImmutable::parse('2026-06-01'),
                pagos: [$this->enCaja('121000.00')],
                imputaciones: [
                    Imputacion::de($factura, Monto::de('60000.00', Moneda::Ars)),
                    Imputacion::de($factura, Monto::de('900000.00', Moneda::Ars)),
                ],
            );
        } catch (CobroInvalido) {
            // Es el fallo que se está probando.
        }

        $this->assertSame(0, Cobro::query()->count());
        $this->assertSame(12100000, $factura->fresh()->saldo()->centavos());
    }

    private function cuentaId(string $codigo): ?int
    {
        return PlanCuenta::query()->where('codigo', $codigo)->value('id');
    }

    private function facturar(): Comprobante
    {
        return app(EmitirComprobante::class)->handle(
            tipo: TipoComprobante::Factura,
            puntoVenta: $this->puntoVenta,
            cliente: $this->cliente,
            renglones: [RenglonFacturado::deProducto($this->robot, '1', alicuota: AlicuotaIva::Veintiuno)],
            fecha: CarbonImmutable::parse('2026-05-10'),
        );
    }

    private function enCaja(string $importe): PagoRecibido
    {
        return PagoRecibido::de(
            $this->caja,
            Monto::de($importe, Moneda::Ars),
            MedioDePago::Efectivo,
        );
    }

    private function cobrar(Comprobante $comprobante, string $importe): Cobro
    {
        return app(RegistrarCobro::class)->handle(
            cliente: $this->cliente,
            fecha: CarbonImmutable::parse('2026-06-01'),
            pagos: [$this->enCaja($importe)],
            imputaciones: [Imputacion::de($comprobante, Monto::de($importe, Moneda::Ars))],
            puntoVenta: $this->puntoVenta,
        );
    }
}
