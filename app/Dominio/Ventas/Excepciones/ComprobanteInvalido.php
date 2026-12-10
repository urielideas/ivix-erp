<?php

namespace App\Dominio\Ventas\Excepciones;

use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use DomainException;

class ComprobanteInvalido extends DomainException
{
    public static function sinRenglones(): self
    {
        return new self('Un comprobante sin renglones no documenta nada.');
    }

    public static function cantidadInvalida(string $cantidad): self
    {
        return new self(
            "«{$cantidad}» no es una cantidad válida: tiene que ser mayor que cero.",
        );
    }

    public static function precioNegativo(): self
    {
        return new self(
            'Un precio negativo no baja el total: para eso está la nota de crédito.',
        );
    }

    public static function serieNoDisponible(Serie $serie): self
    {
        return new self(
            "La unidad «{$serie->numero}» no está disponible: está ".
            '«'.$serie->estado->etiqueta().'». Facturarla dejaría un equipo vendido '.
            'dos veces.',
        );
    }

    public static function sinPrecio(Producto $producto): self
    {
        return new self(
            "«{$producto->codigo}» no tiene precio de lista. Se carga en la ".
            'ficha del producto, o se escribe el precio en el renglón: '.
            'facturarlo en cero sería decir que es gratis.',
        );
    }

    public static function sinCuentaDeVenta(string $producto): self
    {
        return new self(
            "«{$producto}» no tiene cuenta de ventas asignada, así que no se puede ".
            'armar el asiento. Se carga en la ficha del producto.',
        );
    }

    public static function sinEjercicioAbierto(): self
    {
        return new self(
            'No hay ningún ejercicio abierto para registrar el asiento de la venta.',
        );
    }

    public static function faltaLaCuenta(string $codigo, string $nombre): self
    {
        return new self(
            "Falta la cuenta «{$codigo} {$nombre}» en el plan: sin ella no se ".
            'puede armar el asiento de la venta.',
        );
    }
}
