<?php

namespace App\Dominio\Posventa\Excepciones;

use App\Dominio\Posventa\EstadoOrden;
use App\Models\Inventario\Serie;
use App\Models\Posventa\OrdenServicio;
use DomainException;

class OrdenInvalida extends DomainException
{
    public static function noEstaEnElCliente(Serie $serie): self
    {
        return new self(
            "La unidad «{$serie->numero}» no está en poder de ningún cliente: ".
            'está «'.$serie->estado->etiqueta().'». Un equipo que no salió no '.
            'puede volver.',
        );
    }

    public static function yaTieneUnaAbierta(OrdenServicio $abierta): self
    {
        return new self(
            "Esta unidad ya tiene la orden {$abierta->numero} abierta, ".
            '«'.$abierta->estado->etiqueta().'». Dos órdenes sobre el mismo equipo '.
            'son trabajo duplicado y repuestos cargados dos veces.',
        );
    }

    public static function pasoNoPermitido(EstadoOrden $desde, EstadoOrden $hasta): self
    {
        return new self(
            "Una orden «{$desde->etiqueta()}» no puede pasar a «{$hasta->etiqueta()}».",
        );
    }

    public static function todaviaNoSePuedeCerrar(EstadoOrden $estado): self
    {
        return new self(
            "La orden está «{$estado->etiqueta()}»: todavía no se puede entregar el ".
            'equipo. Primero hay que terminarla o dejarla rechazada.',
        );
    }

    public static function enGarantiaNoSeCobra(OrdenServicio $orden): self
    {
        return new self(
            "La orden {$orden->numero} entró en garantía, así que no se le cobra al ".
            'cliente. Si se pudiera cobrar, la garantía no sería garantía.',
        );
    }
}
