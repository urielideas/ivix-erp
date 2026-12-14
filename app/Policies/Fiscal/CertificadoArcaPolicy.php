<?php

declare(strict_types=1);

namespace App\Policies\Fiscal;

use App\Dominio\Acceso\Permiso;
use App\Policies\Politica;

final class CertificadoArcaPolicy extends Politica
{
    protected function paraVer(): Permiso
    {
        return Permiso::FiscalVer;
    }

    protected function paraEscribir(): ?Permiso
    {
        return Permiso::FiscalCertificadoCargar;
    }

    // Sin el certificado no se factura. Se reemplaza cargando otro, no borrando este.
    // El valor por defecto de la política base ya es «nadie»; está dicho acá
    // para que se vea que es una decisión y no un olvido.
    protected function paraBorrar(): ?Permiso
    {
        return null;
    }
}
