<?php

declare(strict_types=1);

namespace App\Policies\Tesoreria;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class CuentaTesoreriaPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::TesoreriaVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::TesoreriaCuentasAdministrar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::TesoreriaCuentasAdministrar;
    }
}
