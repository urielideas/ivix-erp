<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\Acciones\RegistrarTercero;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\Excepciones\TerceroInvalido;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TerceroPedido;
use App\Dominio\Terceros\TipoDocumento;
use App\Models\Terceros\Tercero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las reglas que el alta de un tercero hace cumplir.
 */
class TerceroInvariantesTest extends TestCase
{
    use RefreshDatabase;

    public function test_rechaza_un_alta_sin_ningun_rol(): void
    {
        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/por lo menos una cosa/');

        $this->registrar(roles: []);
    }

    public function test_rechaza_el_mismo_rol_dos_veces(): void
    {
        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/está dos veces/');

        $this->registrar(roles: [RolTercero::Cliente, RolTercero::Cliente]);
    }

    public function test_rechaza_una_razon_social_vacia(): void
    {
        $this->expectException(TerceroInvalido::class);

        $this->registrar(razonSocial: '   ');
    }

    /**
     * A un responsable inscripto hay que poder facturarle, y sin CUIT no se
     * puede. Dejar la ficha a medias significa descubrirlo recién cuando ARCA
     * rechaza el comprobante.
     */
    public function test_exige_cuit_a_un_responsable_inscripto(): void
    {
        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/sin CUIT/');

        $this->registrar(condicionIva: CondicionIva::ResponsableInscripto, sinCuit: true);
    }

    public function test_exige_cuit_a_un_monotributista(): void
    {
        $this->expectException(TerceroInvalido::class);

        $this->registrar(condicionIva: CondicionIva::Monotributista, sinCuit: true);
    }

    public function test_exige_cuit_a_un_exento(): void
    {
        $this->expectException(TerceroInvalido::class);

        $this->registrar(condicionIva: CondicionIva::Exento, sinCuit: true);
    }

    public function test_no_le_exige_cuit_a_un_consumidor_final(): void
    {
        $tercero = $this->registrar(
            condicionIva: CondicionIva::ConsumidorFinal,
            documento: '28.123.456',
        );

        $this->assertSame('28123456', $tercero->numero_documento);
    }

    /**
     * Dos fichas del mismo CUIT son dos cuentas corrientes del mismo cliente:
     * los saldos se parten y ninguno de los dos es el que debe.
     */
    public function test_rechaza_un_documento_que_ya_es_de_otro_tercero(): void
    {
        $this->registrar(cuit: Cuit::de('30-71234567-1'));

        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/ya es del tercero T-00001/');

        $this->registrar(cuit: Cuit::de('30712345671'));
    }

    public function test_exige_numero_de_ingresos_brutos_a_un_local(): void
    {
        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/Ingresos Brutos/');

        $this->registrar(condicionIibb: CondicionIibb::Local, numeroIibb: null);
    }

    public function test_exige_numero_de_ingresos_brutos_en_convenio_multilateral(): void
    {
        $this->expectException(TerceroInvalido::class);

        $this->registrar(condicionIibb: CondicionIibb::ConvenioMultilateral, numeroIibb: null);
    }

    public function test_no_le_exige_numero_a_un_exento_de_ingresos_brutos(): void
    {
        $tercero = $this->registrar(condicionIibb: CondicionIibb::Exento, numeroIibb: null);

        $this->assertSame(CondicionIibb::Exento, $tercero->condicion_iibb);
    }

    public function test_rechaza_dias_de_pago_negativos(): void
    {
        $this->expectException(TerceroInvalido::class);

        $this->registrar(diasPago: -15);
    }

    public function test_no_deja_nada_a_medias_cuando_falla(): void
    {
        try {
            $this->registrar(roles: [RolTercero::Cliente, RolTercero::Cliente]);
        } catch (TerceroInvalido) {
            // El fallo es el que se está probando.
        }

        $this->assertDatabaseCount('terceros', 0);
        $this->assertDatabaseCount('tercero_roles', 0);
    }

    /**
     * El límite de crédito es del rol cliente: a un proveedor no se le fija
     * cuánto nos puede deber, porque el que debe somos nosotros.
     */
    public function test_el_limite_de_credito_va_solo_al_rol_cliente(): void
    {
        $tercero = $this->registrar(
            roles: [RolTercero::Cliente, RolTercero::Proveedor],
            limiteCredito: Monto::de('1000000.00', Moneda::Ars),
        );

        $this->assertSame(100000000, $tercero->rol(RolTercero::Cliente)->limite_credito);
        $this->assertNull($tercero->rol(RolTercero::Proveedor)->limite_credito);
    }

    /**
     * Un proveedor del exterior no tiene CUIT, pero sí un identificador
     * fiscal propio. Si el control de duplicados se saltea los documentos sin
     * tipo reconocido, el mismo proveedor entra dos veces y la cuenta
     * corriente queda partida igual que con un CUIT repetido.
     */
    public function test_rechaza_un_documento_repetido_aunque_no_tenga_tipo_reconocido(): void
    {
        $this->registrarDelExterior('HK91440300MA5F');

        $this->expectException(TerceroInvalido::class);
        $this->expectExceptionMessageMatches('/ya es del tercero/');

        $this->registrarDelExterior('HK91440300MA5F');
    }

    private function registrarDelExterior(string $documento): Tercero
    {
        return app(RegistrarTercero::class)->handle(new TerceroPedido(
            razonSocial: 'Proveedor del exterior',
            condicionIva: CondicionIva::ProveedorDelExterior,
            roles: [RolTercero::Proveedor],
            documento: $documento,
            tipoDocumento: TipoDocumento::SinIdentificar,
        ));
    }

    /**
     * @param  list<RolTercero>|null  $roles
     */
    private function registrar(
        ?string $razonSocial = null,
        ?CondicionIva $condicionIva = null,
        ?array $roles = null,
        ?Cuit $cuit = null,
        ?string $documento = null,
        ?CondicionIibb $condicionIibb = null,
        ?string $numeroIibb = null,
        ?int $diasPago = null,
        ?Monto $limiteCredito = null,
        // Un ?Cuit no distingue «no me lo pasaron» de «va sin CUIT a
        // propósito», y por eso el caso que falta va por su propia bandera.
        bool $sinCuit = false,
    ): Tercero {
        $condicion = $condicionIva ?? CondicionIva::ResponsableInscripto;

        return app(RegistrarTercero::class)->handle(new TerceroPedido(
            razonSocial: $razonSocial ?? 'Prueba S.A.',
            condicionIva: $condicion,
            roles: $roles ?? [RolTercero::Cliente],
            cuit: $cuit ?? ($condicion->exigeCuit() && ! $sinCuit ? Cuit::de('30-71234567-1') : null),
            documento: $documento,
            condicionIibb: $condicionIibb,
            numeroIibb: $numeroIibb,
            limiteCredito: $limiteCredito,
            diasPago: $diasPago,
        ));
    }
}
