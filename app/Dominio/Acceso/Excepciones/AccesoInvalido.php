<?php

namespace App\Dominio\Acceso\Excepciones;

use DomainException;

class AccesoInvalido extends DomainException
{
    public static function ultimoAdministrador(): self
    {
        return new self(
            'No se puede dejar al sistema sin administradores: nadie podría volver '.
            'a dar permisos y habría que arreglarlo tocando la base a mano. '.
            'Nombrá otro administrador primero.',
        );
    }

    public static function rolConUsuarios(string $rol, int $cuantos): self
    {
        return new self(
            "El rol «{$rol}» todavía lo usan {$cuantos} usuarios. Pasalos a otro rol ".
            'antes de borrarlo.',
        );
    }
}
