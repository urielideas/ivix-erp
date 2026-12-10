<?php

namespace Tests\Feature;

use App\Dominio\Comercial\Acciones\RecibirConsultaDelSitio;
use App\Dominio\Comercial\ConsultaDelSitio;
use App\Dominio\Comercial\EstadoOportunidad;
use App\Dominio\Comercial\Excepciones\ConsultaInvalida;
use App\Dominio\Comercial\OrigenDeLaConsulta;
use App\Dominio\Comercial\RoiDelSitio;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\RolTercero;
use App\Models\Comercial\Oportunidad;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las consultas que entran por el sitio.
 *
 * El sitio es la boca del embudo y el ERP es donde se trabaja. Lo que no
 * cruza se pierde: una consulta que queda solo en el sitio es una venta
 * que nadie sigue.
 */
class ConsultasDelSitioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
    }

    public function test_una_consulta_crea_la_oportunidad_y_el_tercero(): void
    {
        $oportunidad = $this->recibir();

        $this->assertInstanceOf(Oportunidad::class, $oportunidad);
        $this->assertSame(EstadoOportunidad::Nueva, $oportunidad->estado);
        $this->assertSame('Logística del Plata S.A.', $oportunidad->tercero->razon_social);
    }

    /**
     * El sitio puede reintentar: un timeout no puede duplicar el trabajo.
     */
    public function test_la_misma_consulta_dos_veces_no_duplica(): void
    {
        $primera = $this->recibir(idEnElSitio: 77);
        $segunda = $this->recibir(idEnElSitio: 77);

        $this->assertSame($primera->id, $segunda->id);
        $this->assertSame(1, Oportunidad::query()->count());
        $this->assertSame(1, Tercero::query()->count());
    }

    /**
     * Dos orígenes distintos pueden traer el mismo número.
     */
    public function test_el_mismo_numero_de_otro_origen_si_entra(): void
    {
        $this->recibir(idEnElSitio: 77, origen: OrigenDeLaConsulta::Contacto);
        $this->recibir(idEnElSitio: 77, origen: OrigenDeLaConsulta::CalculadorRoi);

        $this->assertSame(2, Oportunidad::query()->count());
    }

    public function test_el_mismo_correo_reusa_la_ficha_del_tercero(): void
    {
        $this->recibir(idEnElSitio: 1, email: 'compras@logistica.test');
        $this->recibir(idEnElSitio: 2, email: 'compras@logistica.test');

        $this->assertSame(2, Oportunidad::query()->count());
        $this->assertSame(1, Tercero::query()->count());
    }

    /**
     * Quien preguntó todavía no es cliente.
     *
     * Marcarlo como cliente ensucia la cartera: aparece en las listas de
     * cobranza y en los informes de deuda sin haber comprado nada.
     */
    public function test_el_que_pregunta_entra_como_prospecto_no_como_cliente(): void
    {
        $oportunidad = $this->recibir();

        $roles = $oportunidad->tercero->roles->pluck('rol')->all();

        $this->assertContains(RolTercero::Prospecto, $roles);
        $this->assertNotContains(RolTercero::Cliente, $roles);
    }

    /**
     * A un cliente que ya compró no se le saca el rol por volver a preguntar.
     */
    public function test_un_cliente_que_vuelve_a_preguntar_sigue_siendo_cliente(): void
    {
        $cliente = Tercero::factory()->create([
            'razon_social' => 'Logística del Plata S.A.',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
        ]);
        $cliente->roles()->create(['rol' => RolTercero::Cliente->value]);
        $cliente->contactos()->create([
            'nombre' => 'Marcela Ibáñez',
            'email' => 'compras@logistica.test',
            'es_principal' => true,
        ]);

        $oportunidad = $this->recibir(email: 'compras@logistica.test');

        $this->assertSame($cliente->id, $oportunidad->tercero_id);
        $this->assertContains(
            RolTercero::Cliente,
            $oportunidad->tercero->refresh()->roles->pluck('rol')->all(),
        );
    }

    /**
     * El ROI se guarda tal como lo vio el visitante.
     *
     * Recalcularlo con otros precios haría que el vendedor hable de un
     * número que el prospecto nunca vio.
     */
    public function test_el_roi_se_guarda_tal_como_lo_vio_el_visitante(): void
    {
        $oportunidad = $this->recibir(
            origen: OrigenDeLaConsulta::CalculadorRoi,
            roi: RoiDelSitio::de(
                modelo: 'GS140',
                equipos: 2,
                ahorroMensual: Monto::de('1850000.00', Moneda::Ars),
                ahorroAnual: Monto::de('22200000.00', Moneda::Ars),
                mesesDeRecupero: '11.4',
                horasLiberadasPorMes: '420.5',
            ),
        );

        $this->assertSame(185000000, $oportunidad->ahorroMensual()->centavos());
        $this->assertSame('11.4', $oportunidad->meses_recupero);
        $this->assertSame('GS140', $oportunidad->modelo);
        $this->assertSame(2, $oportunidad->equipos);
    }

    /**
     * Sin forma de contacto no hay oportunidad que trabajar.
     */
    public function test_una_consulta_sin_forma_de_contacto_se_rechaza(): void
    {
        $this->expectException(ConsultaInvalida::class);
        $this->expectExceptionMessageMatches('/contact/i');

        $this->recibir(email: '', telefono: '');
    }

    public function test_alcanza_con_el_telefono(): void
    {
        $oportunidad = $this->recibir(email: '', telefono: '+54 11 5555-1234');

        $contacto = $oportunidad->tercero->contactos()->first();

        $this->assertSame('+54 11 5555-1234', $contacto?->telefono);
    }

    public function test_una_consulta_sin_nombre_ni_empresa_se_rechaza(): void
    {
        $this->expectException(ConsultaInvalida::class);

        $this->recibir(nombre: '', empresa: '');
    }

    /**
     * Sin empresa, la ficha va a nombre de la persona.
     */
    public function test_sin_empresa_la_ficha_va_a_nombre_de_la_persona(): void
    {
        $oportunidad = $this->recibir(nombre: 'Marcela Ibáñez', empresa: '');

        $this->assertSame('Marcela Ibáñez', $oportunidad->tercero->razon_social);
    }

    /**
     * El calculador del sitio también trabaja en dólares.
     *
     * Guardarlo todo como pesos le daría al vendedor un número mil veces
     * equivocado, y lo diría en voz alta frente al prospecto.
     */
    public function test_el_ahorro_en_dolares_no_se_guarda_como_pesos(): void
    {
        $oportunidad = $this->recibir(
            origen: OrigenDeLaConsulta::CalculadorRoi,
            roi: RoiDelSitio::de(
                modelo: 'GS140',
                equipos: 1,
                ahorroMensual: Monto::de('4200.00', Moneda::Usd),
                ahorroAnual: Monto::de('50400.00', Moneda::Usd),
            ),
        );

        $this->assertSame(Moneda::Usd, $oportunidad->ahorroMensual()->moneda());
        $this->assertSame('USD 4.200,00', $oportunidad->ahorroMensual()->conMoneda());
    }

    public function test_el_endpoint_respeta_la_moneda_del_calculador(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $cuerpo = $this->cuerpo();
        $cuerpo['origen'] = 'calculador_roi';
        $cuerpo['roi'] = [
            'modelo' => 'GS140',
            'equipos' => 1,
            'moneda' => 'usd',
            'ahorro_mensual' => 4200,
            'ahorro_anual' => 50400,
        ];

        $this->postJson('/api/sitio/consultas', $cuerpo, ['X-IVIX-Clave' => 'la-clave-buena'])
            ->assertStatus(201);

        $oportunidad = Oportunidad::query()->firstOrFail();

        $this->assertSame(Moneda::Usd, $oportunidad->ahorroMensual()->moneda());
        $this->assertSame(420000, $oportunidad->ahorroMensual()->centavos());
    }

    public function test_el_endpoint_sin_clave_se_rechaza(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $respuesta = $this->postJson('/api/sitio/consultas', $this->cuerpo());

        $respuesta->assertStatus(401);
        $this->assertSame(0, Oportunidad::query()->count());
    }

    public function test_el_endpoint_con_clave_equivocada_se_rechaza(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $respuesta = $this->postJson('/api/sitio/consultas', $this->cuerpo(), [
            'X-IVIX-Clave' => 'otra-cosa',
        ]);

        $respuesta->assertStatus(401);
        $this->assertSame(0, Oportunidad::query()->count());
    }

    public function test_el_endpoint_con_clave_crea_la_oportunidad(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $respuesta = $this->postJson('/api/sitio/consultas', $this->cuerpo(), [
            'X-IVIX-Clave' => 'la-clave-buena',
        ]);

        $respuesta->assertStatus(201)->assertJsonStructure(['id', 'creada']);
        $this->assertSame(1, Oportunidad::query()->count());
    }

    /**
     * El reintento del sitio devuelve la misma y avisa que ya estaba.
     */
    public function test_el_endpoint_es_idempotente(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $primera = $this->postJson('/api/sitio/consultas', $this->cuerpo(), ['X-IVIX-Clave' => 'la-clave-buena']);
        $segunda = $this->postJson('/api/sitio/consultas', $this->cuerpo(), ['X-IVIX-Clave' => 'la-clave-buena']);

        $this->assertSame($primera->json('id'), $segunda->json('id'));
        $this->assertTrue($primera->json('creada'));
        $this->assertFalse($segunda->json('creada'));
        $this->assertSame(1, Oportunidad::query()->count());
    }

    public function test_el_endpoint_rechaza_un_cuerpo_incompleto(): void
    {
        config(['services.sitio.clave' => 'la-clave-buena']);

        $respuesta = $this->postJson('/api/sitio/consultas', ['origen' => 'contacto'], [
            'X-IVIX-Clave' => 'la-clave-buena',
        ]);

        $respuesta->assertStatus(422);
        $this->assertSame(0, Oportunidad::query()->count());
    }

    /**
     * Sin clave configurada el endpoint no atiende a nadie.
     *
     * Un endpoint abierto por olvido de configuración es peor que uno que
     * no anda: nadie se entera.
     */
    public function test_sin_clave_configurada_no_atiende(): void
    {
        config(['services.sitio.clave' => null]);

        $respuesta = $this->postJson('/api/sitio/consultas', $this->cuerpo(), [
            'X-IVIX-Clave' => '',
        ]);

        $respuesta->assertStatus(401);
        $this->assertSame(0, Oportunidad::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function cuerpo(): array
    {
        return [
            'origen' => 'contacto',
            'id_en_el_sitio' => 77,
            'nombre' => 'Marcela Ibáñez',
            'empresa' => 'Logística del Plata S.A.',
            'email' => 'compras@logistica.test',
            'telefono' => '+54 11 5555-1234',
            'mensaje' => 'Quisiera una cotización por dos equipos.',
            'recibida_el' => '2026-12-09 14:30:00',
        ];
    }

    private function recibir(
        int $idEnElSitio = 1,
        OrigenDeLaConsulta $origen = OrigenDeLaConsulta::Contacto,
        string $nombre = 'Marcela Ibáñez',
        string $empresa = 'Logística del Plata S.A.',
        string $email = 'compras@logistica.test',
        string $telefono = '+54 11 5555-1234',
        ?RoiDelSitio $roi = null,
    ): Oportunidad {
        return app(RecibirConsultaDelSitio::class)->handle(
            ConsultaDelSitio::de(
                origen: $origen,
                idEnElSitio: $idEnElSitio,
                nombre: $nombre,
                empresa: $empresa,
                email: $email,
                telefono: $telefono,
                mensaje: 'Quisiera una cotización.',
                recibidaEl: CarbonImmutable::parse('2026-12-09 14:30:00'),
                roi: $roi,
            ),
        );
    }
}
