<?php

namespace App\Dominio\Comun\Excepciones;

use App\Dominio\Comun\Moneda;
use DomainException;

class MonedasDistintas extends DomainException
{
    public static function entre(Moneda $una, Moneda $otra): self
    {
        return new self(sprintf(
            'No se pueden operar importes de monedas distintas: %s y %s. '
            .'Convertí uno a la moneda del otro con una cotización explícita.',
            $una->value,
            $otra->value,
        ));
    }
}
