<?php

namespace App\Dominio\Ventas;

/**
 * Las alícuotas de IVA, con los códigos que usa ARCA.
 *
 * El código importa: es el que va en el comprobante electrónico, y una
 * alícuota correcta con el código equivocado se rechaza igual.
 */
enum AlicuotaIva: int
{
    case NoGravado = 1;
    case Exento = 2;
    case Cero = 3;
    case DosYMedio = 9;
    case Cinco = 8;
    case DiezYMedio = 4;
    case Veintiuno = 5;
    case Veintisiete = 6;

    public function etiqueta(): string
    {
        return match ($this) {
            self::NoGravado => 'No gravado',
            self::Exento => 'Exento',
            self::Cero => '0 %',
            self::DosYMedio => '2,5 %',
            self::Cinco => '5 %',
            self::DiezYMedio => '10,5 %',
            self::Veintiuno => '21 %',
            self::Veintisiete => '27 %',
        };
    }

    /**
     * El factor con el que se multiplica el neto, escrito como texto para
     * que no pase por un float en el camino.
     */
    public function factor(): string
    {
        return match ($this) {
            self::NoGravado, self::Exento, self::Cero => '0',
            self::DosYMedio => '0.025',
            self::Cinco => '0.05',
            self::DiezYMedio => '0.105',
            self::Veintiuno => '0.21',
            self::Veintisiete => '0.27',
        };
    }

    /**
     * No gravado y exento no son lo mismo que gravado al 0 %: los tres dan
     * cero de IVA pero van en columnas distintas del libro.
     */
    public function estaGravado(): bool
    {
        return $this !== self::NoGravado && $this !== self::Exento;
    }
}
