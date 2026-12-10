<?php

namespace App\Dominio\Contabilidad;

enum EstadoEjercicio: string
{
    case Abierto = 'abierto';
    case Cerrado = 'cerrado';
}
