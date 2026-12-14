<?php

declare(strict_types=1);

namespace App\Policies\Acceso;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class RolPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::SistemaRolesAdministrar;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::SistemaRolesAdministrar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::SistemaRolesAdministrar;
    }
}
