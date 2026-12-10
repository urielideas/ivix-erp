<?php

namespace App\Dominio\Compras\Excepciones;

use App\Models\Compras\FacturaCompra;
use Carbon\CarbonImmutable;
use DomainException;

class CompraInvalida extends DomainException
{
    public static function sinRenglones(): self
    {
        return new self('Una factura sin renglones no documenta ninguna compra.');
    }

    public static function yaCargada(FacturaCompra $existente): self
    {
        return new self(
            "«{$existente->escrito()}» de {$existente->tercero->razon_social} ya está ".
            "cargada, con fecha {$existente->fecha->format('d/m/Y')}. Cargarla de ".
            'nuevo sería pagarle dos veces al proveedor y computar el IVA dos veces.',
        );
    }

    public static function numeroInvalido(int $numero): self
    {
        return new self(
            "«{$numero}» no es un número de comprobante: tiene que ser mayor que cero.",
        );
    }

    public static function fechaFutura(CarbonImmutable $fecha): self
    {
        return new self(
            "La factura está fechada el {$fecha->format('d/m/Y')}, que todavía no ".
            'llegó. Casi siempre es el año mal tipeado.',
        );
    }

    public static function cantidadInvalida(string $cantidad): self
    {
        return new self(
            "«{$cantidad}» no es una cantidad válida: tiene que ser mayor que cero.",
        );
    }

    public static function renglonSinCuenta(string $que): self
    {
        return new self(
            "«{$que}» no tiene cuenta donde imputarse. Se carga en la ficha del ".
            'producto, o se elige en el renglón: un gasto sin cuenta es un gasto '.
            'que nadie ve.',
        );
    }

    public static function sinEjercicioAbierto(): self
    {
        return new self('No hay ningún ejercicio abierto para registrar el asiento de la compra.');
    }

    public static function faltaLaCuenta(string $codigo, string $nombre): self
    {
        return new self(
            "Falta la cuenta «{$codigo} {$nombre}» en el plan: sin ella no se ".
            'puede armar el asiento de la compra.',
        );
    }
}
