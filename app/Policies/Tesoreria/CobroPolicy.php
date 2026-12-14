<?php

declare(strict_types=1);

namespace App\Policies\Tesoreria;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class CobroPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::TesoreriaVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::TesoreriaCobrar;
    }

    // Un cobro que entró ya movió plata y ya hizo su asiento.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
