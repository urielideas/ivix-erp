<?php

declare(strict_types=1);

namespace App\Policies;

use App\Dominio\Acceso\Permiso;

final class UserPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::SistemaUsuariosAdministrar;
    }

    // Un usuario no se borra: se desactiva, y así lo que hizo sigue teniendo
    // nombre. Borrarlo dejaría asientos y comprobantes firmados por nadie.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
