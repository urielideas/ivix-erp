<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Acceso\Rol;
use App\Models\Compras\FacturaCompra;
use App\Models\Contabilidad\Asiento;
use App\Models\Fiscal\CertificadoArca;
use App\Models\Fiscal\Empresa;
use App\Models\Tesoreria\Cobro;
use App\Models\Tesoreria\Pago;
use App\Models\User;
use App\Models\Ventas\Comprobante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Nadie entra a una pantalla sin el permiso que le corresponde.
 *
 * En Filament, una pantalla que no dice quién puede entrar queda abierta a
 * cualquiera que tenga sesión: el framework permite salvo que se le niegue.
 * Eso convierte un olvido en un agujero silencioso, y por eso la regla se
 * prueba sobre TODAS las pantallas y no sobre las que uno recuerda.
 */
final class CadaPantallaPideSuPermisoTest extends TestCase
{
    use RefreshDatabase;

    /** Un usuario con sesión y cero permisos: el peor caso realista. */
    private function sinNingunPermiso(): User
    {
        $rol = Rol::query()->create([
            'nombre' => 'Sin permisos',
            'es_administrador' => false,
        ]);

        return User::factory()->create(['rol_id' => $rol->id]);
    }

    /** @return list<class-string> */
    private function pantallas(string $carpeta, string $termina): array
    {
        $clases = [];

        foreach (File::allFiles(app_path('Filament/'.$carpeta)) as $archivo) {
            if (! str_ends_with($archivo->getFilename(), $termina.'.php')) {
                continue;
            }

            $clase = 'App\\Filament\\'.$carpeta.'\\'.str_replace(
                ['/', '.php'],
                ['\\', ''],
                $archivo->getRelativePathname()
            );

            if (class_exists($clase)) {
                $clases[] = $clase;
            }
        }

        return $clases;
    }

    public function test_ninguna_pantalla_se_abre_sin_permiso(): void
    {
        $this->actingAs($this->sinNingunPermiso());

        $abiertas = [];

        foreach ([...$this->pantallas('Resources', 'Resource'), ...$this->pantallas('Pages', '')] as $pantalla) {
            if (method_exists($pantalla, 'canAccess') && $pantalla::canAccess()) {
                $abiertas[] = class_basename($pantalla).'::canAccess';
            }

            if (method_exists($pantalla, 'canViewAny') && $pantalla::canViewAny()) {
                $abiertas[] = class_basename($pantalla).'::canViewAny';
            }

            if (method_exists($pantalla, 'canCreate') && $pantalla::canCreate()) {
                $abiertas[] = class_basename($pantalla).'::canCreate';
            }
        }

        $this->assertSame([], $abiertas, "Pantallas abiertas a un usuario sin permisos:\n- ".implode("\n- ", $abiertas));
    }

    public function test_el_administrador_sigue_entrando_a_todo(): void
    {
        $rol = Rol::query()->create(['nombre' => 'Administrador', 'es_administrador' => true]);
        $this->actingAs(User::factory()->create(['rol_id' => $rol->id]));

        $cerradas = [];

        foreach ([...$this->pantallas('Resources', 'Resource'), ...$this->pantallas('Pages', '')] as $pantalla) {
            if (method_exists($pantalla, 'canAccess') && ! $pantalla::canAccess()) {
                $cerradas[] = class_basename($pantalla);
            }
        }

        // Cerrar de más rompe el sistema igual que cerrar de menos: el dueño
        // que no puede entrar a su propia contabilidad deja de usarlo.
        $this->assertSame([], $cerradas, "Pantallas que ni el administrador abre:\n- ".implode("\n- ", $cerradas));
    }

    public function test_lo_que_ya_movio_plata_no_lo_borra_nadie(): void
    {
        $rol = Rol::query()->create(['nombre' => 'Administrador', 'es_administrador' => true]);
        $admin = User::factory()->create(['rol_id' => $rol->id]);

        $noSeBorran = [
            Asiento::class,
            Comprobante::class,
            FacturaCompra::class,
            Cobro::class,
            Pago::class,
            Empresa::class,
            CertificadoArca::class,
        ];

        $borrables = [];

        foreach ($noSeBorran as $modelo) {
            // Ni siquiera el administrador: no es cuestión de jerarquía, es
            // que el dato es el respaldo de algo que pasó de verdad.
            if ($admin->can('delete', $modelo)) {
                $borrables[] = class_basename($modelo);
            }
        }

        $this->assertSame([], $borrables, 'Lo borra el administrador: '.implode(', ', $borrables));
    }
}
