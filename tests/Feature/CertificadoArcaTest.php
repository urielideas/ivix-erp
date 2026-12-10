<?php

namespace Tests\Feature;

use App\Dominio\Fiscal\Acciones\CargarCertificadoArca;
use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Fiscal\Excepciones\CertificadoInvalido;
use App\Models\Fiscal\CertificadoArca;
use App\Models\Fiscal\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\FabricaDeCertificados;
use Tests\TestCase;

/**
 * La carga del certificado con el que se firma contra ARCA.
 */
class CertificadoArcaTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
    }

    public function test_carga_un_certificado_con_su_clave(): void
    {
        $par = FabricaDeCertificados::par();

        $certificado = $this->cargar($par['certificado'], $par['clave']);

        $this->assertSame(EntornoArca::Homologacion, $certificado->entorno);
        $this->assertTrue($certificado->activo);
        $this->assertTrue($certificado->estaVigente());
    }

    public function test_saca_del_certificado_su_nombre_y_sus_fechas(): void
    {
        $par = FabricaDeCertificados::par(cn: 'ivixrobotics', diasDeVida: 730);

        $certificado = $this->cargar($par['certificado'], $par['clave']);

        $this->assertSame('ivixrobotics', $certificado->nombre_comun);
        $this->assertTrue($certificado->hasta->isAfter(now()->addYear()));
        $this->assertTrue($certificado->desde->isBefore(now()->addMinute()));
    }

    /**
     * Subir una clave que no es la del certificado es el error clásico de
     * esta configuración, y sin este control recién se descubre cuando ARCA
     * rechaza la primera factura.
     */
    public function test_rechaza_una_clave_que_no_corresponde_al_certificado(): void
    {
        $par = FabricaDeCertificados::par();

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessageMatches('/no es la del certificado/');

        $this->cargar($par['certificado'], FabricaDeCertificados::claveSuelta());
    }

    public function test_rechaza_algo_que_no_es_un_certificado(): void
    {
        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessageMatches('/no se pudo leer/i');

        $this->cargar('esto no es un certificado', FabricaDeCertificados::claveSuelta());
    }

    public function test_rechaza_algo_que_no_es_una_clave_privada(): void
    {
        $par = FabricaDeCertificados::par();

        $this->expectException(CertificadoInvalido::class);

        $this->cargar($par['certificado'], 'esto no es una clave');
    }

    public function test_rechaza_un_certificado_ya_vencido(): void
    {
        $par = FabricaDeCertificados::par(diasDeVida: 1);
        $this->travel(2)->days();

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessageMatches('/vencido/');

        $this->cargar($par['certificado'], $par['clave']);
    }

    /**
     * El certificado y la clave se guardan cifrados: quien lea la base no
     * tiene que poder firmar comprobantes a nombre de la empresa.
     */
    public function test_guarda_la_clave_privada_cifrada(): void
    {
        $par = FabricaDeCertificados::par();

        $certificado = $this->cargar($par['certificado'], $par['clave']);

        $enLaBase = \DB::table('certificados_arca')->where('id', $certificado->id)->first();

        $this->assertNotSame($par['clave'], $enLaBase->clave_privada);
        $this->assertStringNotContainsString('PRIVATE KEY', $enLaBase->clave_privada);
        $this->assertSame($par['clave'], $certificado->fresh()->clave_privada);
    }

    /**
     * Cargar uno nuevo desactiva el anterior del mismo entorno: si quedaran
     * dos activos no habría forma de saber con cuál se firma.
     */
    public function test_cargar_uno_nuevo_desactiva_el_anterior(): void
    {
        $viejo = $this->cargar(...array_values(FabricaDeCertificados::par()));
        $nuevo = $this->cargar(...array_values(FabricaDeCertificados::par()));

        $this->assertFalse($viejo->fresh()->activo);
        $this->assertTrue($nuevo->fresh()->activo);
    }

    public function test_no_toca_el_certificado_del_otro_entorno(): void
    {
        $homologacion = $this->cargar(...array_values(FabricaDeCertificados::par()));
        $this->cargar(...[...array_values(FabricaDeCertificados::par()), EntornoArca::Produccion]);

        $this->assertTrue($homologacion->fresh()->activo);
    }

    public function test_avisa_cuantos_dias_le_quedan(): void
    {
        $par = FabricaDeCertificados::par(diasDeVida: 20);

        $certificado = $this->cargar($par['certificado'], $par['clave']);

        $this->assertSame(20, $certificado->diasParaVencer());
        $this->assertTrue($certificado->estaPorVencer());
    }

    public function test_uno_con_dos_anios_por_delante_no_esta_por_vencer(): void
    {
        $par = FabricaDeCertificados::par(diasDeVida: 730);

        $this->assertFalse($this->cargar($par['certificado'], $par['clave'])->estaPorVencer());
    }

    private function cargar(
        string $certificado,
        string $clave,
        EntornoArca $entorno = EntornoArca::Homologacion,
    ): CertificadoArca {
        return app(CargarCertificadoArca::class)->handle(
            empresa: $this->empresa,
            certificado: $certificado,
            clavePrivada: $clave,
            entorno: $entorno,
        );
    }
}
