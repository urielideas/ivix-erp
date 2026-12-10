<?php

namespace App\Dominio\Tesoreria\Excepciones;

use App\Dominio\Comun\Monto;
use App\Models\Compras\FacturaCompra;
use DomainException;

class PagoInvalido extends DomainException
{
    public static function sinSalidas(): self
    {
        return new self('Una orden de pago sin ninguna salida no documenta nada: no salió plata.');
    }

    public static function salidaNoPositiva(Monto $importe): self
    {
        return new self(
            "«{$importe->escrito()}» no sirve como pago: tiene que ser mayor que cero.",
        );
    }

    public static function retencionNoPositiva(Monto $importe): self
    {
        return new self(
            "«{$importe->escrito()}» no sirve como retención: tiene que ser mayor que cero.",
        );
    }

    public static function cuentaSinImputacionContable(string $cuenta): self
    {
        return new self(
            "La cuenta «{$cuenta}» no tiene cuenta contable asignada, así que la ".
            'salida de plata no se podría asentar.',
        );
    }

    public static function masDeLoQueSeDebe(FacturaCompra $factura, Monto $imputado): self
    {
        return new self(
            "A «{$factura->escrito()}» se le quiso imputar {$imputado->escrito()} ".
            "pero solo se debe {$factura->saldo()->escrito()}. El saldo quedaría ".
            'negativo y la cuenta del proveedor mentiría.',
        );
    }

    public static function yaCancelada(FacturaCompra $factura): self
    {
        return new self(
            "«{$factura->escrito()}» ya está cancelada: no queda nada por pagar.",
        );
    }

    public static function deOtroProveedor(FacturaCompra $factura): self
    {
        return new self(
            "«{$factura->escrito()}» es de otro proveedor. Pagar la factura de uno ".
            'con la orden de otro deja las dos cuentas corrientes mal.',
        );
    }

    public static function cancelaMasDeLoQueSalio(Monto $imputado, Monto $disponible): self
    {
        return new self(
            "Se quiso cancelar {$imputado->escrito()} con {$disponible->escrito()} entre ".
            'lo que salió y lo retenido. El resto es plata que no salió de ningún lado.',
        );
    }

    public static function sinEjercicioAbierto(): self
    {
        return new self('No hay ningún ejercicio abierto donde asentar el pago.');
    }

    public static function faltaLaCuenta(string $codigo, string $nombre): self
    {
        return new self(
            "Falta la cuenta «{$codigo}» ({$nombre}) en el plan de cuentas: sin ella ".
            'el asiento del pago no se puede armar.',
        );
    }
}
