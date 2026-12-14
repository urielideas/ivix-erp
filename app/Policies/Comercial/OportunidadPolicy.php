<?php

declare(strict_types=1);

namespace App\Policies\Comercial;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class OportunidadPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::ComercialVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::ComercialTrabajar;
    }

    // Es el rastro de alguien que pidió algo. Se cierra como perdida, no se borra.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
