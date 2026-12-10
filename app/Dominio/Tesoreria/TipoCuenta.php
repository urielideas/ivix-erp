<?php

namespace App\Dominio\Tesoreria;

enum TipoCuenta: string
{
    case Caja = 'caja';
    case Banco = 'banco';
    case Tarjeta = 'tarjeta';
    case Virtual = 'virtual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Caja => 'Caja',
            self::Banco => 'Banco',
            self::Tarjeta => 'Tarjeta',
            self::Virtual => 'Billetera virtual',
        };
    }

    /**
     * Si tiene extracto contra el cual conciliar.
     */
    public function seConcilia(): bool
    {
        return $this !== self::Caja;
    }
}
