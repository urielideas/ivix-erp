<?php

namespace Tests\Feature;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Terceros\CondicionIva;
use App\Models\Fiscal\CertificadoArca;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * IVIX es responsable inscripto: le emite A a otro responsable inscripto
     * y B a todos los demás. Nunca C, que es del monotributista.
     */
    public function test_un_responsable_inscripto_le_emite_a_a_otro_responsable_inscripto(): void
    {
        $letra = LetraComprobante::para(
            emisor: CondicionIva::ResponsableInscripto,
            receptor: CondicionIva::ResponsableInscripto,
        );

        $this->assertSame(LetraComprobante::A, $letra);
    }

    public function test_un_responsable_inscripto_le_emite_b_al_resto(): void
    {
        foreach ([
            CondicionIva::Monotributista,
            CondicionIva::Exento,
            CondicionIva::ConsumidorFinal,
            CondicionIva::NoCategorizado,
            CondicionIva::MonotributistaSocial,
            CondicionIva::NoAlcanzado,
        ] as $receptor) {
            $this->assertSame(
                LetraComprobante::B,
                LetraComprobante::para(CondicionIva::ResponsableInscripto, $receptor),
                "A un {$receptor->etiqueta()} le corresponde B.",
            );
        }
    }

    /**
     * Una exportación lleva E, no B: es otro régimen y otro libro.
     */
    public function test_a_un_cliente_del_exterior_le_emite_e(): void
    {
        $this->assertSame(
            LetraComprobante::E,
            LetraComprobante::para(CondicionIva::ResponsableInscripto, CondicionIva::ClienteDelExterior),
        );
    }

    public function test_un_monotributista_emite_siempre_c(): void
    {
        $this->assertSame(
            LetraComprobante::C,
            LetraComprobante::para(CondicionIva::Monotributista, CondicionIva::ResponsableInscripto),
        );
        $this->assertSame(
            LetraComprobante::C,
            LetraComprobante::para(CondicionIva::Monotributista, CondicionIva::ConsumidorFinal),
        );
    }

    public function test_solo_la_a_discrimina_el_iva(): void
    {
        $this->assertTrue(LetraComprobante::A->discriminaIva());
        $this->assertFalse(LetraComprobante::B->discriminaIva());
        $this->assertFalse(LetraComprobante::C->discriminaIva());
        $this->assertFalse(LetraComprobante::E->discriminaIva());
    }

    /**
     * Mientras falte cualquiera de las tres cosas, lo que se emite es prueba.
     */
    public function test_no_puede_facturar_en_firme_sin_certificado(): void
    {
        $empresa = Empresa::factory()->enProduccion()->create();
        PuntoVenta::factory()->create(['empresa_id' => $empresa->id]);

        $this->assertFalse($empresa->puedeFacturarEnFirme());
    }

    public function test_no_puede_facturar_en_firme_sin_punto_de_venta(): void
    {
        $empresa = Empresa::factory()->enProduccion()->create();
        CertificadoArca::factory()->deProduccion()->create(['empresa_id' => $empresa->id]);

        $this->assertFalse($empresa->puedeFacturarEnFirme());
    }

    public function test_no_puede_facturar_en_firme_apuntando_a_homologacion(): void
    {
        $empresa = Empresa::factory()->create();
        CertificadoArca::factory()->deProduccion()->create(['empresa_id' => $empresa->id]);
        PuntoVenta::factory()->create(['empresa_id' => $empresa->id]);

        $this->assertFalse($empresa->puedeFacturarEnFirme());
    }

    public function test_no_puede_facturar_en_firme_con_el_certificado_vencido(): void
    {
        $empresa = Empresa::factory()->enProduccion()->create();
        CertificadoArca::factory()->deProduccion()->vencido()->create(['empresa_id' => $empresa->id]);
        PuntoVenta::factory()->create(['empresa_id' => $empresa->id]);

        $this->assertFalse($empresa->puedeFacturarEnFirme());
    }

    public function test_un_punto_de_venta_manual_no_habilita_la_electronica(): void
    {
        $empresa = Empresa::factory()->enProduccion()->create();
        CertificadoArca::factory()->deProduccion()->create(['empresa_id' => $empresa->id]);
        PuntoVenta::factory()->manual()->create(['empresa_id' => $empresa->id]);

        $this->assertFalse($empresa->puedeFacturarEnFirme());
    }

    public function test_con_las_tres_cosas_puede_facturar_en_firme(): void
    {
        $empresa = Empresa::factory()->enProduccion()->create();
        CertificadoArca::factory()->deProduccion()->create(['empresa_id' => $empresa->id]);
        PuntoVenta::factory()->create(['empresa_id' => $empresa->id]);

        $this->assertTrue($empresa->puedeFacturarEnFirme());
        $this->assertSame([], $empresa->loQueFaltaParaFacturar());
    }

    /**
     * Hoy IVIX no tiene nada de eso, así que el sistema tiene que decir las
     * tres cosas que faltan y no un «no se puede» a secas.
     */
    public function test_enumera_en_castellano_lo_que_falta(): void
    {
        $falta = Empresa::factory()->create()->loQueFaltaParaFacturar();

        $this->assertCount(3, $falta);
        $this->assertStringContainsString('homologación', $falta[0]);
        $this->assertStringContainsString('certificado', $falta[1]);
        $this->assertStringContainsString('punto de venta', $falta[2]);
    }

    public function test_el_punto_de_venta_se_escribe_con_cuatro_digitos(): void
    {
        $punto = PuntoVenta::factory()->create(['numero' => 3]);

        $this->assertSame('0003', $punto->escrito());
    }

    public function test_el_entorno_de_homologacion_no_es_fiscal(): void
    {
        $this->assertFalse(EntornoArca::Homologacion->esFiscal());
        $this->assertTrue(EntornoArca::Produccion->esFiscal());
    }
}
