<?php

declare(strict_types=1);

namespace App\Policies\Ventas;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class ComprobantePolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::VentasVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::VentasEmitir;
    }

    // Una factura emitida se anula con una nota de crédito. La numeración no puede tener huecos.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
