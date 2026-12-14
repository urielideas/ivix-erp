<?php

declare(strict_types=1);

namespace App\Policies\Inventario;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class SeriePolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::InventarioVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::InventarioSeriesRecibir;
    }

    // Es la historia de una unidad física: dónde estuvo y qué garantía tiene.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
