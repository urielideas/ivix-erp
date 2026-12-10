<?php

namespace App\Dominio\Fiscal;

/**
 * Contra qué ARCA se factura.
 *
 * Homologación es el entorno de prueba: los comprobantes que salen de ahí no
 * tienen validez fiscal y no entran en los libros. Mientras IVIX no tenga el
 * punto de venta y el certificado, el sistema trabaja acá.
 */
enum EntornoArca: string
{
    case Homologacion = 'homologacion';
    case Produccion = 'produccion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Homologacion => 'Homologación (prueba)',
            self::Produccion => 'Producción',
        };
    }

    /**
     * Si los comprobantes que se emiten acá tienen validez fiscal.
     */
    public function esFiscal(): bool
    {
        return $this === self::Produccion;
    }

    public function urlWsaa(): string
    {
        return match ($this) {
            self::Homologacion => 'https://wsaahomo.afip.gov.ar/ws/services/LoginCms',
            self::Produccion => 'https://wsaa.afip.gov.ar/ws/services/LoginCms',
        };
    }

    public function urlFacturacion(): string
    {
        return match ($this) {
            self::Homologacion => 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx',
            self::Produccion => 'https://servicios1.afip.gov.ar/wsfev1/service.asmx',
        };
    }
}
