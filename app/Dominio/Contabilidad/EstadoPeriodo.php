<?php

namespace App\Dominio\Contabilidad;

enum EstadoPeriodo: string
{
    case Abierto = 'abierto';
    case Cerrado = 'cerrado';
}
