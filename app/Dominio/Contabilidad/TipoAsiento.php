<?php

namespace App\Dominio\Contabilidad;

/**
 * Qué clase de asiento es.
 *
 * Importa para los libros y para el cierre: la apertura y el cierre no son
 * movimientos del período y se listan aparte.
 */
enum TipoAsiento: string
{
    case Normal = 'normal';
    case Apertura = 'apertura';
    case Ajuste = 'ajuste';
    case Refundicion = 'refundicion';
    case Cierre = 'cierre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Apertura => 'Apertura',
            self::Ajuste => 'Ajuste',
            self::Refundicion => 'Refundición de resultados',
            self::Cierre => 'Cierre',
        };
    }

    /**
     * Si es un movimiento del ejercicio y no una maniobra de apertura o cierre.
     */
    public function esDelPeriodo(): bool
    {
        return $this === self::Normal || $this === self::Ajuste;
    }
}
