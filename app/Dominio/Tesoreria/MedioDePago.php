<?php

namespace App\Dominio\Tesoreria;

/**
 * Cómo entró o salió la plata.
 *
 * Importa para la conciliación: efectivo entra al momento, un cheque entra
 * cuando se acredita, y una transferencia se busca en el extracto por otro
 * dato. Guardarlo todo como «un pago» obliga a reconstruirlo después.
 */
enum MedioDePago: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case Cheque = 'cheque';
    case ChequeDiferido = 'cheque_diferido';
    case Tarjeta = 'tarjeta';
    case Deposito = 'deposito';
    case Compensacion = 'compensacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::Cheque => 'Cheque al día',
            self::ChequeDiferido => 'Cheque diferido',
            self::Tarjeta => 'Tarjeta',
            self::Deposito => 'Depósito',
            self::Compensacion => 'Compensación',
        };
    }

    /**
     * Si la plata ya está disponible o todavía hay que esperarla.
     */
    public function esInmediato(): bool
    {
        return $this === self::Efectivo
            || $this === self::Transferencia
            || $this === self::Deposito;
    }

    /**
     * Los que necesitan un dato más para poder buscarlos después: número de
     * cheque, de operación, de cupón.
     */
    public function necesitaReferencia(): bool
    {
        return $this !== self::Efectivo && $this !== self::Compensacion;
    }
}
