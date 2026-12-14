<?php

declare(strict_types=1);

namespace App\Policies\Contabilidad;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class AsientoPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::ContabilidadVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::ContabilidadAsientosCrear;
    }

    // Un asiento no se borra: se revierte con otro asiento, y los dos quedan.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
