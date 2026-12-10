<?php

namespace App\Dominio\Terceros;

/**
 * La condición de un tercero frente al IVA.
 *
 * El valor de cada caso es el código con el que ARCA la identifica, porque es
 * el que viaja en el comprobante electrónico. Cambiarlo rompe la facturación.
 */
enum CondicionIva: int
{
    case ResponsableInscripto = 1;
    case Exento = 4;
    case ConsumidorFinal = 5;
    case Monotributista = 6;
    case NoCategorizado = 7;
    case ProveedorDelExterior = 8;
    case ClienteDelExterior = 9;
    case MonotributistaSocial = 13;
    case NoAlcanzado = 15;

    public function etiqueta(): string
    {
        return match ($this) {
            self::ResponsableInscripto => 'Responsable inscripto',
            self::Exento => 'Exento',
            self::ConsumidorFinal => 'Consumidor final',
            self::Monotributista => 'Monotributista',
            self::NoCategorizado => 'No categorizado',
            self::ProveedorDelExterior => 'Proveedor del exterior',
            self::ClienteDelExterior => 'Cliente del exterior',
            self::MonotributistaSocial => 'Monotributista social',
            self::NoAlcanzado => 'No alcanzado',
        };
    }

    /**
     * Si está inscripto en ARCA y por lo tanto tiene CUIT sí o sí.
     *
     * Un consumidor final puede estar identificado solo con el DNI, pero un
     * responsable inscripto sin CUIT no se puede facturar.
     */
    public function exigeCuit(): bool
    {
        return match ($this) {
            self::ResponsableInscripto,
            self::Exento,
            self::Monotributista,
            self::MonotributistaSocial => true,
            default => false,
        };
    }

    /**
     * Si discrimina IVA en sus comprobantes.
     */
    public function discriminaIva(): bool
    {
        return $this === self::ResponsableInscripto;
    }

    public function esDelExterior(): bool
    {
        return $this === self::ProveedorDelExterior || $this === self::ClienteDelExterior;
    }
}
