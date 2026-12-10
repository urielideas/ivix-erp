<?php

namespace Tests\Feature;

use App\Dominio\Acceso\Excepciones\AccesoInvalido;
use App\Dominio\Acceso\Permiso;
use App\Models\Acceso\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Dos roles: el administrador hace todo, el usuario arranca sin nada.
 */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * El administrador puede todo, incluso permisos que todavía no existen
     * cuando se lo creó: si hiciera falta dárselos uno por uno, cada módulo
     * nuevo lo dejaría a medias sin que nadie se entere.
     */
    public function test_el_administrador_puede_todo_sin_que_se_lo_den(): void
    {
        $admin = User::factory()->administrador()->create();

        foreach (Permiso::cases() as $permiso) {
            $this->assertTrue(
                $admin->puede($permiso),
                "El administrador debería poder {$permiso->value}.",
            );
        }
    }

    public function test_un_usuario_nuevo_no_puede_nada(): void
    {
        $usuario = User::factory()->conRol('Depósito')->create();

        foreach (Permiso::cases() as $permiso) {
            $this->assertFalse($usuario->puede($permiso));
        }
    }

    public function test_un_usuario_puede_solo_lo_que_se_le_habilito(): void
    {
        $usuario = User::factory()->conPermisos(Permiso::TercerosVer)->create();

        $this->assertTrue($usuario->puede(Permiso::TercerosVer));
        $this->assertFalse($usuario->puede(Permiso::TercerosCrear));
        $this->assertFalse($usuario->puede(Permiso::ContabilidadVer));
    }

    public function test_se_le_puede_quitar_un_permiso(): void
    {
        $usuario = User::factory()->conPermisos(Permiso::TercerosVer, Permiso::TercerosCrear)->create();

        $usuario->rol->quitar(Permiso::TercerosCrear);

        $this->assertTrue($usuario->fresh()->puede(Permiso::TercerosVer));
        $this->assertFalse($usuario->fresh()->puede(Permiso::TercerosCrear));
    }

    public function test_un_usuario_sin_rol_no_puede_nada(): void
    {
        $usuario = User::factory()->create(['rol_id' => null]);

        $this->assertFalse($usuario->puede(Permiso::TercerosVer));
    }

    /**
     * Un usuario dado de baja conserva su rol pero no entra: si se le quitara
     * el rol se perdería el registro de qué podía hacer cuando pasó lo que
     * haya que auditar.
     */
    public function test_un_usuario_inactivo_no_puede_nada(): void
    {
        $usuario = User::factory()->administrador()->create(['activo' => false]);

        $this->assertFalse($usuario->puede(Permiso::TercerosVer));
    }

    public function test_los_permisos_se_resuelven_tambien_por_el_gate_de_laravel(): void
    {
        $usuario = User::factory()->conPermisos(Permiso::TercerosVer)->create();

        $this->actingAs($usuario);

        $this->assertTrue(Gate::allows(Permiso::TercerosVer->value));
        $this->assertFalse(Gate::allows(Permiso::TercerosCrear->value));
    }

    public function test_el_administrador_pasa_el_gate_de_cualquier_cosa(): void
    {
        $this->actingAs(User::factory()->administrador()->create());

        $this->assertTrue(Gate::allows(Permiso::ContabilidadAsientosAnular->value));
    }

    /**
     * Quedarse sin administradores deja el sistema sin nadie que pueda dar
     * permisos, y eso solo se arregla tocando la base a mano.
     */
    public function test_no_se_puede_dejar_al_sistema_sin_administradores(): void
    {
        $unico = User::factory()->administrador()->create();

        $this->expectException(AccesoInvalido::class);
        $this->expectExceptionMessageMatches('/sin administradores/');

        $unico->rol->quitarLaAdministracion();
    }

    public function test_se_puede_degradar_un_rol_si_queda_otro_administrador(): void
    {
        User::factory()->administrador()->create();
        $segundo = Rol::factory()->administrador()->create(['nombre' => 'Administración 2']);
        User::factory()->create(['rol_id' => $segundo->id]);

        $segundo->quitarLaAdministracion();

        $this->assertFalse($segundo->fresh()->es_administrador);
    }

    public function test_dar_un_permiso_dos_veces_no_lo_duplica(): void
    {
        $rol = Rol::factory()->create();

        $rol->dar(Permiso::TercerosVer);
        $rol->dar(Permiso::TercerosVer);

        $this->assertSame(1, $rol->permisos()->count());
    }

    public function test_sincronizar_deja_exactamente_los_permisos_pasados(): void
    {
        $rol = Rol::factory()->con(Permiso::TercerosVer, Permiso::TercerosCrear)->create();

        $rol->sincronizarPermisos([
            Permiso::TercerosVer->value,
            Permiso::ContabilidadVer->value,
        ]);

        $this->assertTrue($rol->puede(Permiso::TercerosVer));
        $this->assertTrue($rol->puede(Permiso::ContabilidadVer));
        $this->assertFalse($rol->puede(Permiso::TercerosCrear));
        $this->assertSame(2, $rol->permisos()->count());
    }

    public function test_sincronizar_con_una_lista_vacia_deja_al_rol_sin_nada(): void
    {
        $rol = Rol::factory()->con(Permiso::TercerosVer)->create();

        $rol->sincronizarPermisos([]);

        $this->assertSame(0, $rol->permisos()->count());
    }

    /**
     * Un valor que no es un permiso conocido viene de un formulario viejo o
     * de alguien tocando el HTML. Guardarlo dejaría una fila apuntando a una
     * pantalla que no existe y que nadie sabría interpretar despues.
     */
    public function test_sincronizar_ignora_lo_que_no_es_un_permiso(): void
    {
        $rol = Rol::factory()->create();

        $rol->sincronizarPermisos(['terceros.ver', 'inventado.total', '']);

        $this->assertSame(1, $rol->permisos()->count());
        $this->assertTrue($rol->puede(Permiso::TercerosVer));
    }

    /**
     * Los permisos se agrupan por módulo para poder mostrarlos en pantalla
     * sin una lista de cincuenta renglones sueltos.
     */
    public function test_los_permisos_se_agrupan_por_modulo(): void
    {
        $agrupados = Permiso::porModulo();

        $this->assertArrayHasKey('Contabilidad', $agrupados);
        $this->assertArrayHasKey('Terceros', $agrupados);
        $this->assertContains(Permiso::TercerosVer, $agrupados['Terceros']);
    }

    public function test_cada_permiso_se_explica_en_castellano(): void
    {
        foreach (Permiso::cases() as $permiso) {
            $this->assertNotSame('', $permiso->etiqueta());
            $this->assertNotSame('', $permiso->modulo());
        }
    }
}
