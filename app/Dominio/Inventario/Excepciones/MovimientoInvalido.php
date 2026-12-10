<?php

namespace App\Dominio\Inventario\Excepciones;

use App\Dominio\Inventario\EstadoSerie;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use DomainException;

class MovimientoInvalido extends DomainException
{
    public static function productoSinSerie(Producto $producto): self
    {
        return new self(
            "«{$producto->codigo} {$producto->nombre}» no lleva número de serie. ".
            'Cargarle una es inventar un control que nadie va a sostener.',
        );
    }

    public static function serieRepetida(Producto $producto, string $numero): self
    {
        return new self(
            "La serie «{$numero}» ya está cargada para {$producto->codigo}. ".
            'Si llegaron dos unidades, cada una tiene su propio número.',
        );
    }

    public static function pasoNoPermitido(EstadoSerie $desde, EstadoSerie $hasta): self
    {
        return new self(
            "Una unidad «{$desde->etiqueta()}» no puede pasar a «{$hasta->etiqueta()}».",
        );
    }

    public static function faltaElDeposito(EstadoSerie $estado): self
    {
        return new self(
            "Una unidad «{$estado->etiqueta()}» está en nuestro poder, así que tiene que ".
            'estar en algún depósito: sin eso no se puede contar ni encontrar.',
        );
    }

    public static function faltaElTercero(): self
    {
        return new self(
            'Hay que decir a quién se le entrega. Sin eso no hay garantía que '.
            'reclamar ni service que atender.',
        );
    }

    public static function mismoDeposito(Deposito $deposito): self
    {
        return new self(
            "La unidad ya está en «{$deposito->nombre}». Un traslado que no mueve nada ".
            'solo ensucia la historia.',
        );
    }
}
