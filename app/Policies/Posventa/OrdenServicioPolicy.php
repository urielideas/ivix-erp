<?php

declare(strict_types=1);

namespace App\Policies\Posventa;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class OrdenServicioPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::PosventaVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::PosventaRecibir;
    }

    // Es el respaldo de lo que se le hizo al equipo de un cliente.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
