<?php

namespace App\Dominio\Ventas;

/**
 * Los tipos de comprobante que emite IVIX.
 *
 * Cada combinación de tipo y letra tiene su propio código de ARCA y su
 * propia numeración: son series separadas.
 */
enum TipoComprobante: string
{
    case Factura = 'factura';
    case NotaCredito = 'nota_credito';
    case NotaDebito = 'nota_debito';
    case Remito = 'remito';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Factura => 'Factura',
            self::NotaCredito => 'Nota de crédito',
            self::NotaDebito => 'Nota de débito',
            self::Remito => 'Remito',
        };
    }

    /**
     * Resta en la cuenta del cliente en vez de sumar.
     */
    public function esCredito(): bool
    {
        return $this === self::NotaCredito;
    }

    /**
     * Un remito mueve mercadería pero no es un comprobante de venta: no
     * genera asiento ni lleva IVA.
     */
    public function tieneEfectoContable(): bool
    {
        return $this !== self::Remito;
    }
}
