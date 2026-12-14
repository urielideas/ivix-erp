<?php

declare(strict_types=1);

namespace App\Policies;

use App\Dominio\Acceso\Permiso;
use App\Models\User;

/**
 * Quién puede hacer qué con cada cosa del sistema.
 *
 * Vive acá y no en las pantallas por dos razones. La primera es que Filament
 * permite lo que no se le niega: una pantalla que se olvida de decir quién
 * entra queda abierta a cualquiera con sesión, y el olvido no se ve. La
 * segunda es que el borrado no pasa por los métodos de la pantalla: definir
 * ahí un «no se puede borrar» no borra nada, y parece que sí.
 *
 * El valor por defecto de borrar es «nadie». Un sistema de gestión no borra:
 * anula, y deja el rastro. Las pocas cosas que sí se borran son de catálogo
 * —una cuenta que nunca se usó, un depósito que se abrió por error— y lo
 * dicen de a una.
 */
abstract class Politica
{
    /** Qué permiso hace falta para mirar. */
    abstract protected function paraVer(): Permiso;

    /** Qué permiso hace falta para crear o modificar. */
    protected function paraEscribir(): ?Permiso
    {
        return $this->paraVer();
    }

    /** Qué permiso hace falta para borrar. Null es nadie, ni el administrador. */
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }

    public function viewAny(User $usuario): bool
    {
        return $usuario->puede($this->paraVer());
    }

    public function view(User $usuario): bool
    {
        return $usuario->puede($this->paraVer());
    }

    public function create(User $usuario): bool
    {
        return $this->dejaPasar($usuario, $this->paraEscribir());
    }

    public function update(User $usuario): bool
    {
        return $this->dejaPasar($usuario, $this->paraEscribir());
    }

    public function delete(User $usuario): bool
    {
        return $this->dejaPasar($usuario, $this->paraBorrar());
    }

    public function deleteAny(User $usuario): bool
    {
        return $this->delete($usuario);
    }

    public function restore(User $usuario): bool
    {
        return false;
    }

    public function forceDelete(User $usuario): bool
    {
        return false;
    }

    private function dejaPasar(User $usuario, ?Permiso $permiso): bool
    {
        return $permiso !== null && $usuario->puede($permiso);
    }
}
