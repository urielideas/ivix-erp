<?php

namespace Tests\Feature;

use App\Dominio\Terceros\Provincia;
use App\Dominio\Terceros\TipoDomicilio;
use App\Models\Terceros\Domicilio;
use App\Models\Terceros\Tercero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomicilioTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_tercero_puede_tener_varios_domicilios(): void
    {
        $tercero = Tercero::factory()->create();

        Domicilio::factory()->de(TipoDomicilio::Legal)->para($tercero)->create();
        Domicilio::factory()->de(TipoDomicilio::Entrega)->para($tercero)->create();

        $this->assertCount(2, $tercero->refresh()->domicilios);
    }

    /**
     * El domicilio legal es el que va en la factura. Si no hay uno marcado,
     * el comprobante saldría sin domicilio y ARCA lo rechaza.
     */
    public function test_el_domicilio_para_facturar_es_el_legal(): void
    {
        $tercero = Tercero::factory()->create();
        Domicilio::factory()->de(TipoDomicilio::Entrega)->para($tercero)->create();
        $legal = Domicilio::factory()->de(TipoDomicilio::Legal)->para($tercero)->create();

        $this->assertSame($legal->id, $tercero->refresh()->domicilioParaFacturar()?->id);
    }

    public function test_si_no_hay_legal_usa_el_comercial(): void
    {
        $tercero = Tercero::factory()->create();
        Domicilio::factory()->de(TipoDomicilio::Entrega)->para($tercero)->create();
        $comercial = Domicilio::factory()->de(TipoDomicilio::Comercial)->para($tercero)->create();

        $this->assertSame($comercial->id, $tercero->refresh()->domicilioParaFacturar()?->id);
    }

    public function test_sin_domicilios_no_devuelve_ninguno(): void
    {
        $tercero = Tercero::factory()->create();

        $this->assertNull($tercero->domicilioParaFacturar());
    }

    public function test_se_escribe_en_una_linea(): void
    {
        $domicilio = Domicilio::factory()->create([
            'calle' => 'Av. Corrientes',
            'numero' => '1234',
            'piso' => '7',
            'departamento' => 'B',
            'localidad' => 'Ciudad Autónoma de Buenos Aires',
            'provincia' => Provincia::Caba,
            'codigo_postal' => 'C1043AAZ',
        ]);

        $this->assertSame(
            'Av. Corrientes 1234, piso 7 «B», Ciudad Autónoma de Buenos Aires, '.
            'Ciudad Autónoma de Buenos Aires (C1043AAZ)',
            $domicilio->escrito(),
        );
    }

    public function test_se_escribe_sin_piso_cuando_no_lo_tiene(): void
    {
        $domicilio = Domicilio::factory()->create([
            'calle' => 'Ruta 8 km 60',
            'numero' => null,
            'piso' => null,
            'departamento' => null,
            'localidad' => 'Pilar',
            'provincia' => Provincia::BuenosAires,
            'codigo_postal' => 'B1629',
        ]);

        $this->assertSame(
            'Ruta 8 km 60, Pilar, Buenos Aires (B1629)',
            $domicilio->escrito(),
        );
    }
}
