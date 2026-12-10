<?php

namespace App\Dominio\Contabilidad;

/**
 * Cómo viene escrito un importe en el archivo que se importa.
 *
 * Se elige, no se adivina. «1.500,00» leído con el formato equivocado da mil
 * quinientos pesos o uno con cincuenta, y la diferencia no la nota nadie
 * hasta que el balance no cierra. Adivinar por heurística acierta casi
 * siempre, y «casi» acá no alcanza.
 */
enum FormatoDecimal: string
{
    case Coma = 'coma';
    case Punto = 'punto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Coma => 'Coma decimal: 1.500,00 (lo habitual acá)',
            self::Punto => 'Punto decimal: 1,500.00',
        };
    }

    public function separadorDecimal(): string
    {
        return $this === self::Coma ? ',' : '.';
    }

    public function separadorDeMiles(): string
    {
        return $this === self::Coma ? '.' : ',';
    }
}
