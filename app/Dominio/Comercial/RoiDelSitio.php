<?php

namespace App\Dominio\Comercial;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;

/**
 * El cálculo de ahorro que el visitante vio en el sitio.
 *
 * Se guarda tal cual vino y no se recalcula: si el ERP lo rehiciera con
 * otros precios, el vendedor abriría la conversación con un número que el
 * prospecto nunca vio.
 */
final readonly class RoiDelSitio
{
    private function __construct(
        public string $modelo,
        public int $equipos,
        public Monto $ahorroMensual,
        public Monto $ahorroAnual,
        public ?string $mesesDeRecupero,
        public ?string $horasLiberadasPorMes,
    ) {}

    public static function de(
        string $modelo,
        int $equipos,
        Monto $ahorroMensual,
        Monto $ahorroAnual,
        ?string $mesesDeRecupero = null,
        ?string $horasLiberadasPorMes = null,
    ): self {
        return new self(
            $modelo,
            max(1, $equipos),
            $ahorroMensual,
            $ahorroAnual,
            $mesesDeRecupero,
            $horasLiberadasPorMes,
        );
    }

    /**
     * En qué moneda lo calculó el visitante.
     */
    public function moneda(): Moneda
    {
        return $this->ahorroMensual->moneda();
    }
}
