<?php

namespace App\Dominio\Posventa;

/**
 * Por dónde va una orden de servicio.
 *
 * El circuito se declara acá y no en cada pantalla: una orden no puede
 * darse por terminada sin que nadie la haya mirado.
 */
enum EstadoOrden: string
{
    case Recibida = 'recibida';
    case EnDiagnostico = 'en_diagnostico';
    case Presupuestada = 'presupuestada';
    case EsperandoRepuestos = 'esperando_repuestos';
    case EnReparacion = 'en_reparacion';
    case Terminada = 'terminada';
    case Entregada = 'entregada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recibida => 'Recibida',
            self::EnDiagnostico => 'En diagnóstico',
            self::Presupuestada => 'Presupuestada, esperando al cliente',
            self::EsperandoRepuestos => 'Esperando repuestos',
            self::EnReparacion => 'En reparación',
            self::Terminada => 'Terminada, lista para entregar',
            self::Entregada => 'Entregada',
            self::Rechazada => 'Rechazada por el cliente',
        };
    }

    /**
     * @return list<self>
     */
    public function siguientes(): array
    {
        return match ($this) {
            self::Recibida => [self::EnDiagnostico, self::Rechazada],

            self::EnDiagnostico => [
                self::Presupuestada,
                self::EsperandoRepuestos,
                self::EnReparacion,
                self::Rechazada,
            ],

            // El cliente aprueba o no. Si no aprueba, se le devuelve igual.
            self::Presupuestada => [self::EnReparacion, self::EsperandoRepuestos, self::Rechazada],

            self::EsperandoRepuestos => [self::EnReparacion, self::Rechazada],

            self::EnReparacion => [self::Terminada, self::EsperandoRepuestos],

            // Terminada y Rechazada se cierran entregando el equipo, y eso lo
            // hace la acción de cierre, no un cambio de estado suelto.
            self::Terminada, self::Rechazada => [self::Entregada],

            self::Entregada => [],
        };
    }

    public function puedePasarA(self $otro): bool
    {
        return in_array($otro, $this->siguientes(), true);
    }

    /**
     * Si el equipo todavía está en el taller.
     */
    public function estaAbierta(): bool
    {
        return $this !== self::Entregada;
    }

    /**
     * Si ya se puede devolver el equipo.
     */
    public function sePuedeCerrar(): bool
    {
        return $this === self::Terminada || $this === self::Rechazada;
    }

    public function color(): string
    {
        return match ($this) {
            self::Recibida => 'gray',
            self::EnDiagnostico, self::EnReparacion => 'warning',
            self::Presupuestada, self::EsperandoRepuestos => 'info',
            self::Terminada => 'success',
            self::Entregada => 'primary',
            self::Rechazada => 'danger',
        };
    }
}
