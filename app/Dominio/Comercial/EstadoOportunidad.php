<?php

namespace App\Dominio\Comercial;

/**
 * En qué anda la oportunidad.
 */
enum EstadoOportunidad: string
{
    case Nueva = 'nueva';
    case Contactada = 'contactada';
    case Cotizada = 'cotizada';
    case Ganada = 'ganada';
    case Perdida = 'perdida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Nueva => 'Nueva',
            self::Contactada => 'Contactada',
            self::Cotizada => 'Cotizada',
            self::Ganada => 'Ganada',
            self::Perdida => 'Perdida',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Nueva => 'warning',
            self::Contactada => 'info',
            self::Cotizada => 'primary',
            self::Ganada => 'success',
            self::Perdida => 'gray',
        };
    }

    /**
     * Si todavía hay algo que hacer.
     */
    public function estaAbierta(): bool
    {
        return $this !== self::Ganada && $this !== self::Perdida;
    }
}
