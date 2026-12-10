<?php

namespace App\Dominio\Contabilidad\Excepciones;

use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use DomainException;

class AsientoInvalido extends DomainException
{
    public static function descuadrado(Monto $debe, Monto $haber): self
    {
        return new self(sprintf(
            'El asiento no cuadra: el debe suma %s y el haber %s, una diferencia de %s.',
            self::escrito($debe),
            self::escrito($haber),
            self::escrito($debe->menos($haber)),
        ));
    }

    public static function sinRenglonesSuficientes(int $cuantos): self
    {
        return new self(
            "Un asiento necesita al menos dos renglones y se pidió con {$cuantos}."
        );
    }

    public static function cuentaNoImputable(PlanCuenta $cuenta): self
    {
        return new self(sprintf(
            'La cuenta %s (%s) no acepta imputaciones: es de agrupación o está inactiva.',
            $cuenta->codigo,
            $cuenta->nombre,
        ));
    }

    public static function importeNoPositivo(PlanCuenta $cuenta, Monto $importe): self
    {
        return new self(sprintf(
            'El renglón de la cuenta %s tiene un importe de %s. '
            .'Un renglón lleva un importe positivo; el lado lo decide el debe o el haber.',
            $cuenta->codigo,
            self::escrito($importe),
        ));
    }

    public static function fechaFueraDelEjercicio(CarbonImmutable $fecha, Ejercicio $ejercicio): self
    {
        return new self(sprintf(
            'La fecha %s está fuera del ejercicio %d, que va del %s al %s.',
            $fecha->format('d/m/Y'),
            $ejercicio->numero,
            $ejercicio->desde->format('d/m/Y'),
            $ejercicio->hasta->format('d/m/Y'),
        ));
    }

    public static function ejercicioCerrado(Ejercicio $ejercicio): self
    {
        return new self(
            "El ejercicio {$ejercicio->numero} está cerrado: no admite asientos nuevos."
        );
    }

    public static function periodoCerrado(CarbonImmutable $fecha): self
    {
        return new self(sprintf(
            'El período que contiene al %s está cerrado. '
            .'Para corregir algo de un período cerrado hace falta un asiento en uno abierto.',
            $fecha->format('d/m/Y'),
        ));
    }

    public static function monedasMezcladas(): self
    {
        return new self(
            'Todos los renglones de un asiento van en la moneda del asiento. '
            .'Un importe en otra moneda se convierte con una cotización explícita.'
        );
    }

    public static function yaRegistrado(int $numero): self
    {
        return new self(
            "El asiento {$numero} ya está registrado y no se modifica. "
            .'Para corregirlo hace falta un asiento que lo revierta.'
        );
    }

    /**
     * Con enteros, no dividiendo por 100: el mensaje de un descuadre de un
     * centavo no es el lugar donde introducir un error de coma flotante.
     */
    private static function escrito(Monto $monto): string
    {
        $centavos = $monto->centavos();
        $magnitud = abs($centavos);

        return sprintf(
            '%s %s%s,%02d',
            $monto->moneda()->value,
            $centavos < 0 ? '-' : '',
            number_format(intdiv($magnitud, 100), 0, ',', '.'),
            $magnitud % 100,
        );
    }
}
