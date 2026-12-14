<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Dominio\Comercial\Acciones\RecibirConsultaDelSitio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

/**
 * El endpoint del sitio es lo único del ERP que contesta sin sesión.
 * Todo lo que entra por ahí lo escribe un desconocido.
 */
final class SeguridadDelPuenteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sitio.clave' => 'clave-de-prueba']);

        // Los contadores viven en el caché y sobreviven de una prueba a la
        // otra: sin esto, la que cuenta hasta 429 le deja el cupo gastado a
        // la siguiente y la hace fallar sin que nada esté mal.
        Cache::flush();
    }

    /** @return array<string, mixed> */
    private function consulta(array $cambios = []): array
    {
        return array_merge([
            'origen' => 'contacto',
            'id_en_el_sitio' => 1,
            'nombre' => 'Visitante',
            'email' => 'visitante@ejemplo.com',
            'recibida_el' => '2026-12-14T10:00:00-03:00',
        ], $cambios);
    }

    public function test_el_mensaje_tiene_un_limite_de_tamanio(): void
    {
        $respuesta = $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta([
                'mensaje' => str_repeat('a', 20_001),
            ]));

        $respuesta->assertStatus(422)->assertJsonValidationErrors('mensaje');
    }

    public function test_un_mensaje_largo_pero_razonable_entra(): void
    {
        $respuesta = $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta([
                'mensaje' => str_repeat('a', 5_000),
            ]));

        $respuesta->assertStatus(201);
    }

    public function test_el_endpoint_corta_despues_de_demasiadas_consultas(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
                ->postJson('/api/sitio/consultas', $this->consulta(['id_en_el_sitio' => $i]));
        }

        $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta(['id_en_el_sitio' => 999]))
            ->assertStatus(429);
    }

    /**
     * Un número que el sitio nunca mandaría, pero que alguien con la clave sí
     * puede: «1e400» pasa is_numeric y al convertirlo a float da infinito.
     */
    public function test_un_numero_absurdo_no_revienta_el_endpoint(): void
    {
        $respuesta = $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta([
                'roi' => [
                    'modelo' => 'GS140',
                    'ahorro_mensual' => '1e400',
                    'ahorro_anual' => 1,
                ],
            ]));

        // 422 y no 500: el que manda tiene que enterarse de qué está mal, y
        // una traza del framework le cuenta de más al que está probando.
        $respuesta->assertStatus(422);
    }

    public function test_lo_que_no_es_un_correo_no_entra_como_correo(): void
    {
        $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta([
                'email' => 'esto no es un correo',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_el_nombre_no_puede_pasar_de_lo_que_entra_en_la_columna(): void
    {
        // La empresa se copia al nombre cuando el nombre viene vacío, y la
        // columna del nombre es más corta: en Postgres eso es un 500.
        $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta([
                'nombre' => null,
                'empresa' => str_repeat('a', 175),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('empresa');
    }

    public function test_un_error_inesperado_no_cuenta_como_esta_hecho_el_sistema(): void
    {
        // Con el modo de depuración encendido, que es como queda una
        // instalación recién hecha si nadie lo apaga.
        config(['app.debug' => true]);

        /*
         * La falla se provoca a propósito y desde adentro. Buscar una entrada
         * que reviente sería probar esa entrada; lo que hay que probar es qué
         * se contesta cuando algo falla, sea lo que sea.
         */
        $this->mock(RecibirConsultaDelSitio::class, function ($simulada): void {
            $simulada->shouldReceive('handle')
                ->andThrow(new RuntimeException('se cayó la base de datos'));
        });

        $respuesta = $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta());

        $respuesta->assertStatus(500);

        $cuerpo = $respuesta->getContent() ?: '';

        foreach (['vendor', 'Illuminate', '.php', 'trace', 'se cayó la base'] as $delata) {
            $this->assertStringNotContainsString(
                $delata,
                $cuerpo,
                'El endpoint público contó de más: '.$delata
            );
        }
    }

    public function test_la_clave_equivocada_no_gasta_el_cupo_de_las_buenas(): void
    {
        // Más que el cupo de escritura: con un solo freno compartido, esto
        // lo agota y el sitio queda mudo.
        for ($i = 1; $i <= 70; $i++) {
            $this->withHeader('X-IVIX-Clave', 'la-que-no-es')
                ->postJson('/api/sitio/consultas', $this->consulta());
        }

        // Quien tiene la clave sigue pudiendo trabajar: si no, cualquiera
        // apaga el puente mandando basura sin clave.
        $this->withHeader('X-IVIX-Clave', 'clave-de-prueba')
            ->postJson('/api/sitio/consultas', $this->consulta())
            ->assertStatus(201);
    }
}
