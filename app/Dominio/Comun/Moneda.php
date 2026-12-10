<?php

namespace App\Dominio\Comun;

enum Moneda: string
{
    case Ars = 'ARS';
    case Usd = 'USD';

    /**
     * Cuántos decimales tiene la unidad mínima de la moneda.
     */
    public function decimales(): int
    {
        return 2;
    }
}
