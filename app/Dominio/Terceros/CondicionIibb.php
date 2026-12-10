<?php

namespace App\Dominio\Terceros;

/**
 * La condición de un tercero frente a Ingresos Brutos.
 *
 * Define si corresponde percibirle o retenerle, y con qué alícuota según la
 * jurisdicción.
 */
enum CondicionIibb: string
{
    case Local = 'local';
    case ConvenioMultilateral = 'convenio_multilateral';
    case Exento = 'exento';
    case NoInscripto = 'no_inscripto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Local => 'Local',
            self::ConvenioMultilateral => 'Convenio multilateral',
            self::Exento => 'Exento',
            self::NoInscripto => 'No inscripto',
        };
    }

    public function exigeNumero(): bool
    {
        return $this === self::Local || $this === self::ConvenioMultilateral;
    }
}
