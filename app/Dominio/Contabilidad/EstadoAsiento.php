<?php

namespace App\Dominio\Contabilidad;

enum EstadoAsiento: string
{
    /**
     * Cargado pero todavía sin efecto contable: se puede editar y borrar.
     */
    case Borrador = 'borrador';

    /**
     * Asentado en el Libro Diario. No se modifica ni se borra nunca: si está
     * mal, se corrige con otro asiento que lo revierte.
     */
    case Registrado = 'registrado';
}
