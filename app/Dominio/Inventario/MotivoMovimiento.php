<?php

namespace App\Dominio\Inventario;

/**
 * Por qué se movió una unidad.
 *
 * El motivo no se deduce del cambio de estado: entregar por una venta y
 * devolver una reparación terminan los dos en «entregada», y para la
 * garantía no son lo mismo.
 */
enum MotivoMovimiento: string
{
    case Recepcion = 'recepcion';
    case Traslado = 'traslado';
    case Reserva = 'reserva';
    case LiberacionDeReserva = 'liberacion_de_reserva';
    case Entrega = 'entrega';
    case IngresoPorServicio = 'ingreso_por_servicio';
    case Devolucion = 'devolucion';
    case Reemplazo = 'reemplazo';
    case Baja = 'baja';
    case Ajuste = 'ajuste';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recepcion => 'Recepción',
            self::Traslado => 'Traslado entre depósitos',
            self::Reserva => 'Reserva',
            self::LiberacionDeReserva => 'Liberación de la reserva',
            self::Entrega => 'Entrega',
            self::IngresoPorServicio => 'Ingreso por servicio técnico',
            self::Devolucion => 'Devolución al cliente',
            self::Reemplazo => 'Reemplazo por garantía',
            self::Baja => 'Baja',
            self::Ajuste => 'Ajuste de inventario',
        };
    }

    /**
     * Un ajuste no nace de ninguna operación: alguien lo decidió. Por eso se
     * marca aparte, para poder revisarlos todos juntos.
     */
    public function esManual(): bool
    {
        return $this === self::Ajuste;
    }
}
