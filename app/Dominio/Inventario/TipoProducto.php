<?php

namespace App\Dominio\Inventario;

enum TipoProducto: string
{
    case Bien = 'bien';
    case Servicio = 'servicio';
    case Repuesto = 'repuesto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bien => 'Bien de cambio',
            self::Servicio => 'Servicio',
            self::Repuesto => 'Repuesto',
        };
    }

    /**
     * Un servicio no ocupa lugar ni se cuenta.
     */
    public function llevaStock(): bool
    {
        return $this !== self::Servicio;
    }
}
