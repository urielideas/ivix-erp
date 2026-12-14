<?php

declare(strict_types=1);

namespace App\Policies\Contabilidad;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class PlanCuentaPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::ContabilidadVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::ContabilidadPlanEditar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::ContabilidadPlanEditar;
    }
}
