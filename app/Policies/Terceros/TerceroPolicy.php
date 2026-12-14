<?php

declare(strict_types=1);

namespace App\Policies\Terceros;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class TerceroPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::TercerosVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::TercerosEditar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::TercerosDesactivar;
    }
}
