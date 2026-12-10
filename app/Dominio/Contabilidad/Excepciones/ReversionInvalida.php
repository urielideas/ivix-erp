<?php

namespace App\Dominio\Contabilidad\Excepciones;

use App\Models\Contabilidad\Asiento;
use DomainException;

class ReversionInvalida extends DomainException
{
    public static function noEstaRegistrado(Asiento $asiento): self
    {
        return new self(
            "El asiento {$asiento->numero} no está registrado, así que no hay ".
            'nada que revertir. Un borrador se corrige o se descarta.',
        );
    }

    public static function yaFueRevertido(Asiento $asiento): self
    {
        return new self(
            "El asiento {$asiento->numero} ya fue revertido por el ".
            "{$asiento->revertido_por_id}. Revertirlo otra vez duplicaría la ".
            'corrección.',
        );
    }

    public static function esUnaReversion(Asiento $asiento): self
    {
        return new self(
            "El asiento {$asiento->numero} ya es una reversión. Revertirla ".
            'sería volver a aplicar el original por la ventana: si hace falta '.
            'ese efecto, se registra un asiento nuevo que diga por qué.',
        );
    }
}
