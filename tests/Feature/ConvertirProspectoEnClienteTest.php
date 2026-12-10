<?php

namespace Tests\Feature;

use App\Dominio\Comercial\Acciones\ConvertirEnCliente;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\RolTercero;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cuando el prospecto compra.
 */
class ConvertirProspectoEnClienteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
    }

    public function test_le_da_el_rol_de_cliente(): void
    {
        $tercero = $this->prospecto();

        app(ConvertirEnCliente::class)->handle($tercero);

        $this->assertContains(
            RolTercero::Cliente,
            $tercero->refresh()->roles->pluck('rol')->all(),
        );
    }

    /**
     * El cliente necesita cuenta corriente o no hay dónde acumular su saldo.
     */
    public function test_le_abre_la_cuenta_corriente(): void
    {
        $tercero = $this->prospecto();

        app(ConvertirEnCliente::class)->handle($tercero);

        $rol = $tercero->refresh()->roles->firstWhere('rol', RolTercero::Cliente);
        $cuenta = PlanCuenta::query()->find($rol->cuenta_id);

        $this->assertSame(RolTercero::Cliente->cuentaPorDefecto(), $cuenta?->codigo);
    }

    /**
     * Prospecto quiere decir «todavía no compró». Dejar los dos roles deja la
     * ficha diciendo dos cosas contrarias a la vez.
     */
    public function test_deja_de_ser_prospecto(): void
    {
        $tercero = $this->prospecto();

        app(ConvertirEnCliente::class)->handle($tercero);

        $this->assertNotContains(
            RolTercero::Prospecto,
            $tercero->refresh()->roles->pluck('rol')->all(),
        );
    }

    /**
     * Dos veces no son dos cuentas corrientes del mismo tercero.
     */
    public function test_convertirlo_dos_veces_no_duplica_el_rol(): void
    {
        $tercero = $this->prospecto();

        app(ConvertirEnCliente::class)->handle($tercero);
        app(ConvertirEnCliente::class)->handle($tercero);

        $clientes = $tercero->refresh()->roles
            ->filter(fn ($r): bool => $r->rol === RolTercero::Cliente);

        $this->assertCount(1, $clientes);
    }

    /**
     * Los otros roles no se tocan: el mismo taller puede comprarnos y
     * vendernos.
     */
    public function test_no_le_saca_los_otros_roles(): void
    {
        $tercero = $this->prospecto();
        $tercero->roles()->create(['rol' => RolTercero::Proveedor->value]);

        app(ConvertirEnCliente::class)->handle($tercero);

        $this->assertContains(
            RolTercero::Proveedor,
            $tercero->refresh()->roles->pluck('rol')->all(),
        );
    }

    private function prospecto(): Tercero
    {
        $tercero = Tercero::factory()->create([
            'razon_social' => 'Shopping Alto Rosario S.A.',
            'condicion_iva' => CondicionIva::NoCategorizado,
        ]);

        $tercero->roles()->create(['rol' => RolTercero::Prospecto->value]);

        return $tercero->refresh();
    }
}
