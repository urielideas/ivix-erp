<?php

namespace App\Dominio\Inventario;

/**
 * Dónde está una unidad física y qué le puede pasar después.
 *
 * Es el centro del negocio: la garantía, el RMA y el service cuelgan de
 * dónde está cada robot y de qué le pasó antes. Por eso los pasos
 * permitidos se declaran acá y no en cada pantalla que mueve stock.
 */
enum EstadoSerie: string
{
    case EnStock = 'en_stock';
    case Reservada = 'reservada';
    case Entregada = 'entregada';
    case EnServicio = 'en_servicio';
    case DeBaja = 'de_baja';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnStock => 'En stock',
            self::Reservada => 'Reservada',
            self::Entregada => 'Entregada',
            self::EnServicio => 'En servicio técnico',
            self::DeBaja => 'Dada de baja',
        };
    }

    /**
     * A dónde puede ir desde acá.
     *
     * @return list<self>
     */
    public function siguientes(): array
    {
        return match ($this) {
            // Todavía no salió, así que no puede volver por una falla.
            self::EnStock => [self::Reservada, self::Entregada, self::DeBaja],

            self::Reservada => [self::EnStock, self::Entregada, self::DeBaja],

            // Reservar lo que ya tiene el cliente es prometer dos veces la
            // misma máquina.
            self::Entregada => [self::EnServicio, self::DeBaja],

            // Vuelve al cliente reparada, o se queda acá si se la reemplazó.
            self::EnServicio => [self::Entregada, self::EnStock, self::DeBaja],

            // El final. Una máquina de baja que reaparece en stock borra el
            // motivo por el que se la dio de baja.
            self::DeBaja => [],
        };
    }

    public function puedePasarA(self $otro): bool
    {
        return in_array($otro, $this->siguientes(), true);
    }

    /**
     * Si la unidad está físicamente en nuestro poder. Para el recuento y
     * para la vista de depósito.
     */
    public function estaEnCasa(): bool
    {
        return match ($this) {
            self::EnStock, self::Reservada, self::EnServicio => true,
            self::Entregada, self::DeBaja => false,
        };
    }

    /**
     * Más angosto que estar en casa: una reservada está acá pero ya tiene
     * dueño.
     */
    public function estaDisponible(): bool
    {
        return $this === self::EnStock;
    }

    public function color(): string
    {
        return match ($this) {
            self::EnStock => 'success',
            self::Reservada => 'warning',
            self::Entregada => 'info',
            self::EnServicio => 'danger',
            self::DeBaja => 'gray',
        };
    }
}
