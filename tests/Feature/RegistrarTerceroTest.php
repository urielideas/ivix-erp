<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\Acciones\RegistrarTercero;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TerceroPedido;
use App\Models\Terceros\Tercero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarTerceroTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_un_cliente_responsable_inscripto(): void
    {
        $tercero = app(RegistrarTercero::class)->handle(
            new TerceroPedido(
                razonSocial: 'Supermercados del Sur S.A.',
                condicionIva: CondicionIva::ResponsableInscripto,
                roles: [RolTercero::Cliente],
                cuit: Cuit::de('30-71234567-1'),
            ),
        );

        $this->assertSame('Supermercados del Sur S.A.', $tercero->razon_social);
        $this->assertSame('30712345671', $tercero->numero_documento);
        $this->assertSame(CondicionIva::ResponsableInscripto, $tercero->condicion_iva);
        $this->assertTrue($tercero->tieneRol(RolTercero::Cliente));
        $this->assertFalse($tercero->tieneRol(RolTercero::Proveedor));
        $this->assertTrue($tercero->activo);
    }

    public function test_le_asigna_un_codigo_correlativo(): void
    {
        $primero = $this->registrarCliente('30-71234567-1');
        $segundo = $this->registrarCliente('20-12345678-6');

        $this->assertSame('T-00001', $primero->codigo);
        $this->assertSame('T-00002', $segundo->codigo);
    }

    /**
     * Un mismo tercero puede ser cliente y proveedor a la vez: le compramos
     * repuestos al taller al que además le vendemos equipos. Son dos roles de
     * una sola entidad, no dos fichas que después hay que conciliar a mano.
     */
    public function test_un_tercero_puede_ser_cliente_y_proveedor_a_la_vez(): void
    {
        $tercero = app(RegistrarTercero::class)->handle(
            new TerceroPedido(
                razonSocial: 'Taller Mecánico Rivadavia S.R.L.',
                condicionIva: CondicionIva::ResponsableInscripto,
                roles: [RolTercero::Cliente, RolTercero::Proveedor],
                cuit: Cuit::de('33-12345678-0'),
            ),
        );

        $this->assertTrue($tercero->tieneRol(RolTercero::Cliente));
        $this->assertTrue($tercero->tieneRol(RolTercero::Proveedor));
        $this->assertCount(2, $tercero->roles);
    }

    public function test_guarda_el_limite_de_credito_y_los_dias_de_pago(): void
    {
        $tercero = app(RegistrarTercero::class)->handle(
            new TerceroPedido(
                razonSocial: 'Distribuidora Norte S.A.',
                condicionIva: CondicionIva::ResponsableInscripto,
                roles: [RolTercero::Cliente],
                cuit: Cuit::de('30-71234567-1'),
                limiteCredito: Monto::de('5000000.00', Moneda::Ars),
                diasPago: 30,
            ),
        );

        $rol = $tercero->rol(RolTercero::Cliente);

        $this->assertSame(500000000, $rol->limite_credito);
        $this->assertSame(30, $rol->dias_pago);
    }

    public function test_un_consumidor_final_puede_no_tener_cuit(): void
    {
        $tercero = app(RegistrarTercero::class)->handle(
            new TerceroPedido(
                razonSocial: 'Juan Pérez',
                condicionIva: CondicionIva::ConsumidorFinal,
                roles: [RolTercero::Cliente],
                documento: '28123456',
            ),
        );

        $this->assertSame('28123456', $tercero->numero_documento);
        $this->assertNull($tercero->cuit());
    }

    public function test_devuelve_el_cuit_como_objeto_de_valor(): void
    {
        $tercero = $this->registrarCliente('30-71234567-1');

        $this->assertSame('30-71234567-1', $tercero->cuit()?->escrito());
    }

    private function registrarCliente(string $cuit): Tercero
    {
        return app(RegistrarTercero::class)->handle(
            new TerceroPedido(
                razonSocial: 'Cliente '.$cuit,
                condicionIva: CondicionIva::ResponsableInscripto,
                roles: [RolTercero::Cliente],
                cuit: Cuit::de($cuit),
            ),
        );
    }
}
