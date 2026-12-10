<?php

namespace App\Dominio\Fiscal;

enum ModalidadPuntoVenta: string
{
    case Electronico = 'electronico';
    case Manual = 'manual';
    case Controlador = 'controlador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Electronico => 'Factura electrónica',
            self::Manual => 'Talonario manual',
            self::Controlador => 'Controlador fiscal',
        };
    }

    public function usaWebService(): bool
    {
        return $this === self::Electronico;
    }
}
