<?php

namespace App\Providers;

use App\Dominio\Acceso\Permiso;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Un modelo que se guarda con una propiedad que no existe es casi
        // siempre un error de tipeo que nadie ve hasta que falta un dato.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        $this->registrarPermisos();
        $this->limitarElPuenteConElSitio();
    }

    /**
     * Dos frenos distintos para el endpoint del sitio.
     *
     * Este cuenta todo lo que golpea la puerta, con clave o sin ella: es lo
     * que impide probar claves de a millones.
     *
     * El otro freno, el de lo que sí escribe en la base, vive adentro de
     * ClaveDelSitio y no acá. Puesto acá como un segundo «throttle», la
     * prioridad de middleware de Laravel lo adelanta a la verificación de
     * la clave, y entonces cualquiera sin clave le gasta el cupo al sitio.
     */
    private function limitarElPuenteConElSitio(): void
    {
        RateLimiter::for('sitio-puerta', fn (Request $pedido) => Limit::perMinute(120)->by($pedido->ip()));
    }

    /**
     * Cada permiso del dominio queda disponible como habilidad del Gate.
     *
     * Así `@can`, `$this->authorize()` y las pantallas de Filament usan las
     * mismas reglas que `User::puede()`, y no hay dos listas que se puedan
     * desincronizar.
     */
    private function registrarPermisos(): void
    {
        // El administrador pasa antes de cualquier chequeo: devolver null
        // deja seguir a las reglas de abajo para todos los demás.
        /*
                 * El administrador puede todo, con una excepción: borrar.
                 *
                 * Eso no lo decide el cargo sino la política de cada cosa, porque hay
                 * cosas que no se borran nunca. Un asiento, una factura emitida, un
                 * cobro: son el respaldo de algo que pasó de verdad, y un libro que
                 * alguien puede vaciar no respalda nada, por más dueño que sea.
                 *
                 * Lo que sí se borra —una cuenta del plan que nunca se usó, un
                 * depósito abierto por error— lo dice su política, y ahí el
                 * administrador pasa igual que cualquiera con el permiso.
                 */
        Gate::before(function (User $usuario, string $habilidad): ?bool {
            if (! $usuario->esAdministrador()) {
                return null;
            }

            return in_array($habilidad, ['delete', 'deleteAny', 'forceDelete', 'restore'], true)
                ? null
                : true;
        });

        foreach (Permiso::cases() as $permiso) {
            Gate::define(
                $permiso->value,
                fn (User $usuario): bool => $usuario->puede($permiso),
            );
        }
    }
}
