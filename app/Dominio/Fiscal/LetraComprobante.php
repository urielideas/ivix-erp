<?php

namespace App\Dominio\Fiscal;

use App\Dominio\Terceros\CondicionIva;

/**
 * La letra del comprobante.
 *
 * No la elige quien factura: sale de la condición frente al IVA del que emite
 * y del que recibe. Equivocarla es un problema fiscal para los dos, porque
 * define si el receptor puede computarse el crédito fiscal.
 */
enum LetraComprobante: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case E = 'E';
    case M = 'M';

    /**
     * Qué letra corresponde entre estas dos condiciones.
     *
     * IVIX es responsable inscripto, así que en la práctica emite A y B, y E
     * cuando exporta. La C está contemplada porque el mismo cálculo sirve
     * para leer un comprobante de un proveedor monotributista.
     */
    public static function para(CondicionIva $emisor, CondicionIva $receptor): self
    {
        if ($receptor === CondicionIva::ClienteDelExterior) {
            return self::E;
        }

        // Un monotributista o un exento no discriminan IVA: todo lo que
        // emiten es C, sin importar quién lo reciba.
        if (! $emisor->discriminaIva()) {
            return self::C;
        }

        return $receptor->discriminaIva() ? self::A : self::B;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::A => 'A',
            self::B => 'B',
            self::C => 'C',
            self::E => 'E (exportación)',
            self::M => 'M',
        };
    }

    /**
     * Si el IVA va desglosado en el comprobante.
     *
     * Solo la A. En la B el IVA está incluido en el precio y el receptor no
     * se lo puede computar.
     */
    public function discriminaIva(): bool
    {
        return $this === self::A || $this === self::M;
    }

    /**
     * Si el comprobante entra en el libro de IVA.
     */
    public function vaAlLibroDeIva(): bool
    {
        return true;
    }
}
