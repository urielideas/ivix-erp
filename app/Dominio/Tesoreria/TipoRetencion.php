<?php

namespace App\Dominio\Tesoreria;

/**
 * Lo que IVIX retiene al pagarle a un proveedor.
 *
 * Retener no es descontar: es cobrarle un impuesto en nombre de ARCA. La
 * plata retenida no es de IVIX ni del proveedor, hay que depositarla.
 */
enum TipoRetencion: string
{
    case Ganancias = 'ganancias';
    case Iva = 'iva';
    case Suss = 'suss';
    case Iibb = 'iibb';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ganancias => 'Retención de Ganancias',
            self::Iva => 'Retención de IVA',
            self::Suss => 'Retención de SUSS',
            self::Iibb => 'Retención de Ingresos Brutos',
        };
    }

    /**
     * Dónde queda la deuda hasta que se deposite.
     */
    public function cuenta(): string
    {
        return match ($this) {
            self::Ganancias => '2.1.02.003',
            self::Iva => '2.1.02.004',
            self::Suss => '2.1.02.005',
            self::Iibb => '2.1.02.010',
        };
    }
}
