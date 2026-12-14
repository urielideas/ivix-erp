<?php

declare(strict_types=1);

namespace App\Policies\Compras;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class FacturaCompraPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::ComprasVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::ComprasRegistrar;
    }

    // Ya computó IVA crédito fiscal: borrarla descuadra la posición del mes.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
