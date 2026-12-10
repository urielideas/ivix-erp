<?php

namespace App\Dominio\Comercial;

/**
 * Por dónde entró la consulta.
 *
 * No es decorativo: una consulta del calculador trae el ahorro que el
 * visitante ya vio, y eso cambia con qué número abre el vendedor.
 */
enum OrigenDeLaConsulta: string
{
    case Contacto = 'contacto';
    case CalculadorRoi = 'calculador_roi';
    case Newsletter = 'newsletter';
    case Concesionarios = 'concesionarios';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Contacto => 'Formulario de contacto',
            self::CalculadorRoi => 'Calculador de ROI',
            self::Newsletter => 'Suscripción al newsletter',
            self::Concesionarios => 'Quiero ser concesionario',
        };
    }

    /**
     * Qué tan caliente llega. Quien calculó su ahorro ya se convenció solo.
     */
    public function esDeAltaIntencion(): bool
    {
        return $this === self::CalculadorRoi || $this === self::Concesionarios;
    }
}
