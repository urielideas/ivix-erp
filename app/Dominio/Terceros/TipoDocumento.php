<?php

namespace App\Dominio\Terceros;

/**
 * El tipo de documento con el que se identifica un tercero.
 *
 * El valor es el código de ARCA, igual que en CondicionIva.
 */
enum TipoDocumento: int
{
    case Cuit = 80;
    case Cuil = 86;
    case Cdi = 87;
    case Pasaporte = 94;
    case Dni = 96;
    case SinIdentificar = 99;

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cuit => 'CUIT',
            self::Cuil => 'CUIL',
            self::Cdi => 'CDI',
            self::Pasaporte => 'Pasaporte',
            self::Dni => 'DNI',
            self::SinIdentificar => 'Sin identificar',
        };
    }

    /**
     * Si el número lleva dígito verificador de módulo 11.
     */
    public function llevaVerificador(): bool
    {
        return match ($this) {
            self::Cuit, self::Cuil, self::Cdi => true,
            default => false,
        };
    }
}
