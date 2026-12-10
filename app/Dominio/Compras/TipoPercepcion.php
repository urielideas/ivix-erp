<?php

namespace App\Dominio\Compras;

/**
 * Las percepciones que le cobran a IVIX en una factura de compra.
 *
 * No son un gasto: son pagos a cuenta de impuestos propios, así que van al
 * activo. Contabilizarlas como gasto sería regalar plata que se puede
 * descontar de lo que hay que pagar después.
 */
enum TipoPercepcion: string
{
    case Iva = 'iva';
    case Iibb = 'iibb';
    case Ganancias = 'ganancias';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Iva => 'Percepción de IVA',
            self::Iibb => 'Percepción de IIBB',
            self::Ganancias => 'Percepción de Ganancias',
        };
    }

    /**
     * La cuenta del activo donde se acumula hasta descontarla.
     */
    public function cuenta(): string
    {
        return match ($this) {
            self::Iva => '1.1.03.003',
            self::Iibb => '1.1.03.005',
            self::Ganancias => '1.1.03.004',
        };
    }
}
