<?php

namespace App\Dominio\Comercial\Excepciones;

use DomainException;

class ConsultaInvalida extends DomainException
{
    public static function sinFormaDeContacto(): self
    {
        return new self(
            'La consulta no trae ni correo ni teléfono. Una oportunidad que no '.
            'se puede contactar no es una oportunidad.',
        );
    }

    public static function sinNombre(): self
    {
        return new self(
            'La consulta no trae ni nombre ni empresa: no hay a nombre de quién '.
            'abrir la ficha.',
        );
    }
}
