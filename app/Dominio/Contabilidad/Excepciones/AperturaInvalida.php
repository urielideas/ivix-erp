<?php

namespace App\Dominio\Contabilidad\Excepciones;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;
use DomainException;

class AperturaInvalida extends DomainException
{
    public static function vacia(): self
    {
        return new self('No hay ningún saldo para cargar.');
    }

    public static function noCuadra(Monto $debe, Monto $haber): self
    {
        $diferencia = $debe->centavos() >= $haber->centavos()
            ? $debe->menos($haber)
            : $haber->menos($debe);

        $lado = $debe->centavos() > $haber->centavos() ? 'al debe' : 'al haber';

        return new self(
            "El balance de apertura no cuadra: sobran {$diferencia->escrito()} {$lado}. ".
            'Falta una cuenta o hay un importe mal tipeado.',
        );
    }

    public static function cuentaDeResultado(PlanCuenta $cuenta): self
    {
        return new self(
            "«{$cuenta->codigo} {$cuenta->nombre}» es una cuenta de resultado, y las ".
            'cuentas de resultado arrancan en cero todos los ejercicios: lo que ganó '.
            'o perdió el anterior ya está en Resultados no asignados. Abrir con saldo '.
            'acá duplicaría ese resultado.',
        );
    }

    public static function ejercicioConMovimientos(int $cuantos): self
    {
        return new self(
            "El ejercicio ya tiene {$cuantos} asientos. Una apertura posterior los ".
            'dejaría debajo de un saldo inicial que no existía cuando se cargaron.',
        );
    }

    public static function saldoEnCero(PlanCuenta $cuenta): self
    {
        return new self(
            "«{$cuenta->codigo} {$cuenta->nombre}» viene con saldo en cero. Una cuenta ".
            'sin saldo no va en la apertura.',
        );
    }

    public static function cuentaRepetida(PlanCuenta $cuenta): self
    {
        return new self(
            "«{$cuenta->codigo} {$cuenta->nombre}» está dos veces. Cada cuenta lleva un ".
            'solo saldo: si hay que sumar dos renglones, se suman antes de cargarlos.',
        );
    }
}
