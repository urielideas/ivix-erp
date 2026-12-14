<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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
