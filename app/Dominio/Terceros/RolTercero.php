<?php

namespace App\Dominio\Terceros;

/**
 * Qué es este tercero para la empresa.
 *
 * Son roles y no tipos: el mismo taller puede comprarnos equipos y vendernos
 * repuestos. Si fueran tipos habría dos fichas del mismo CUIT y dos cuentas
 * corrientes que después hay que conciliar a mano.
 */
enum RolTercero: string
{
    case Prospecto = 'prospecto';
    case Cliente = 'cliente';
    case Proveedor = 'proveedor';
    case Empleado = 'empleado';
    case Transportista = 'transportista';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Prospecto => 'Prospecto',
            self::Cliente => 'Cliente',
            self::Proveedor => 'Proveedor',
            self::Empleado => 'Empleado',
            self::Transportista => 'Transportista',
        };
    }

    /**
     * La cuenta del plan donde se acumula su saldo en cuenta corriente.
     */
    public function cuentaPorDefecto(): ?string
    {
        return match ($this) {
            // Un prospecto no tiene cuenta corriente: todavía no se le
            // vendió nada.
            self::Prospecto => null,
            self::Cliente => '1.1.02.001',
            self::Proveedor => '2.1.01.001',
            self::Empleado => '2.1.03.001',
            self::Transportista => '2.1.01.004',
        };
    }

    /**
     * Si el saldo de su cuenta corriente es un crédito nuestro.
     */
    public function esDeudor(): bool
    {
        return $this === self::Cliente;
    }
}
