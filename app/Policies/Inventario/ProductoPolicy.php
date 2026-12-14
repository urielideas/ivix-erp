<?php

declare(strict_types=1);

namespace App\Policies\Inventario;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class ProductoPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::InventarioVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::InventarioProductosEditar;
    }

    protected function paraBorrar(): ?Permiso
    {
        return Permiso::InventarioProductosEditar;
    }
}
