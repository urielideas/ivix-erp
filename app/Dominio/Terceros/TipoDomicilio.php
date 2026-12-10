<?php

namespace App\Dominio\Terceros;

enum TipoDomicilio: string
{
    case Legal = 'legal';
    case Comercial = 'comercial';
    case Entrega = 'entrega';
    case Deposito = 'deposito';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Legal => 'Legal',
            self::Comercial => 'Comercial',
            self::Entrega => 'De entrega',
            self::Deposito => 'Depósito',
        };
    }
}
