<?php

namespace Tests\Feature;

use App\Dominio\Terceros\TipoDocumento;
use App\Models\Terceros\Tercero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cómo se muestra el documento de un tercero.
 */
class TerceroDocumentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_cuit_se_muestra_con_guiones(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::Cuit->value,
            'numero_documento' => '30712345671',
        ]);

        $this->assertSame('30-71234567-1', $tercero->documentoEscrito());
    }

    public function test_un_dni_se_muestra_con_puntos(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::Dni->value,
            'numero_documento' => '28123456',
        ]);

        $this->assertSame('28.123.456', $tercero->documentoEscrito());
    }

    /**
     * Un proveedor del exterior se identifica con el número de su país, que
     * puede tener letras. Separarlo en miles no tiene sentido y castearlo a
     * número lo convierte en cero: el identificador se perdería de la
     * pantalla, del remito y de la orden de compra.
     */
    public function test_un_identificador_extranjero_se_muestra_tal_cual(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::SinIdentificar->value,
            'numero_documento' => 'HK91440300MA5F',
        ]);

        $this->assertSame('HK91440300MA5F', $tercero->documentoEscrito());
    }

    public function test_un_pasaporte_se_muestra_tal_cual(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::Pasaporte->value,
            'numero_documento' => 'AAD123456',
        ]);

        $this->assertSame('AAD123456', $tercero->documentoEscrito());
    }

    public function test_sin_documento_no_muestra_nada(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::SinIdentificar->value,
            'numero_documento' => null,
        ]);

        $this->assertNull($tercero->documentoEscrito());
    }

    /**
     * Un número con tipo CUIT pero verificador roto no debería existir, pero
     * si quedó de una importación no puede tumbar la pantalla.
     */
    public function test_un_cuit_guardado_mal_se_muestra_sin_romper(): void
    {
        $tercero = Tercero::factory()->create([
            'tipo_documento' => TipoDocumento::Cuit->value,
            'numero_documento' => '30712345679',
        ]);

        $this->assertSame('30.712.345.679', $tercero->documentoEscrito());
        $this->assertNull($tercero->cuit());
    }
}
