<?php

namespace App\Providers;

use App\Dominio\Acceso\Permiso;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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
        Gate::before(fn (User $usuario): ?bool => $usuario->esAdministrador() ? true : null);

        foreach (Permiso::cases() as $permiso) {
            Gate::define(
                $permiso->value,
                fn (User $usuario): bool => $usuario->puede($permiso),
            );
        }
    }
}
