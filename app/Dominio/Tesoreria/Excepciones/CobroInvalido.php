<?php

namespace App\Dominio\Tesoreria\Excepciones;

use App\Dominio\Comun\Monto;
use App\Models\Ventas\Comprobante;
use DomainException;

class CobroInvalido extends DomainException
{
    public static function sinPagos(): self
    {
        return new self('Un recibo sin ningún pago no documenta nada: no entró plata.');
    }

    public static function pagoNoPositivo(Monto $importe): self
    {
        return new self(
            "«{$importe->escrito()}» no sirve como pago: tiene que ser mayor que cero.",
        );
    }

    public static function masDeLoQueSeDebe(Comprobante $comprobante, Monto $imputado): self
    {
        return new self(
            "A «{$comprobante->escrito()}» se le quiso imputar {$imputado->escrito()} ".
            "pero solo debe {$comprobante->saldo()->escrito()}. El saldo quedaría ".
            'negativo y la cuenta corriente mentiría.',
        );
    }

    public static function yaCancelado(Comprobante $comprobante): self
    {
        return new self(
            "«{$comprobante->escrito()}» ya está cancelado: no queda nada por cobrar.",
        );
    }

    public static function deOtroCliente(Comprobante $comprobante): self
    {
        return new self(
            "«{$comprobante->escrito()}» es de otro cliente: ".
            "{$comprobante->tercero->razon_social}. Imputarlo acá sería cobrarle ".
            'a uno la deuda de otro.',
        );
    }

    public static function imputaMasDeLoQueEntro(Monto $imputado, Monto $recibido): self
    {
        return new self(
            "Se quiso imputar {$imputado->escrito()} pero entraron ".
            "{$recibido->escrito()}: estaría cancelando deuda con plata que no ".
            'entró.',
        );
    }

    public static function sinEjercicioAbierto(): self
    {
        return new self('No hay ningún ejercicio abierto para registrar el asiento del cobro.');
    }

    public static function faltaLaCuenta(string $codigo, string $nombre): self
    {
        return new self(
            "Falta la cuenta «{$codigo} {$nombre}» en el plan: sin ella no se ".
            'puede armar el asiento del cobro.',
        );
    }

    public static function cuentaSinImputacionContable(string $cuenta): self
    {
        return new self(
            "La cuenta de tesorería «{$cuenta}» no tiene cuenta contable ".
            'asignada, así que la plata que entre ahí no se puede registrar.',
        );
    }
}
