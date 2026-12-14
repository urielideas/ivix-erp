<?php

declare(strict_types=1);

namespace App\Policies\Fiscal;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class PuntoVentaPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::FiscalVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::FiscalPuntosVentaAdministrar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::FiscalPuntosVentaAdministrar;
    }
}
