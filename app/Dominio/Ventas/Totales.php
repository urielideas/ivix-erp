<?php

namespace App\Dominio\Ventas;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;

/**
 * Los totales de un comprobante.
 *
 * El IVA se calcula sobre el neto acumulado de cada alícuota, no renglón
 * por renglón. Redondeando en cada renglón y sumando, el total da distinto,
 * y esa diferencia es la que rechaza ARCA.
 */
final readonly class Totales
{
    /**
     * @param  array<int, array{neto: Monto, iva: Monto}>  $porAlicuota
     */
    private function __construct(
        private Monto $neto,
        private Monto $iva,
        private array $porAlicuota,
    ) {}

    /**
     * @param  list<RenglonFacturado>  $renglones
     */
    public static function de(array $renglones, Moneda $moneda): self
    {
        $netoPorAlicuota = [];

        foreach ($renglones as $renglon) {
            $codigo = $renglon->alicuota->value;

            $netoPorAlicuota[$codigo] = isset($netoPorAlicuota[$codigo])
                ? $netoPorAlicuota[$codigo]->mas($renglon->neto())
                : $renglon->neto();
        }

        $neto = Monto::cero($moneda);
        $iva = Monto::cero($moneda);
        $filas = [];

        foreach ($netoPorAlicuota as $codigo => $netoDeLaAlicuota) {
            $alicuota = AlicuotaIva::from($codigo);

            // Una sola vez por alícuota, acá.
            $ivaDeLaAlicuota = $netoDeLaAlicuota->por($alicuota->factor(), Redondeo::AlPar);

            $filas[$codigo] = ['neto' => $netoDeLaAlicuota, 'iva' => $ivaDeLaAlicuota];

            $neto = $neto->mas($netoDeLaAlicuota);
            $iva = $iva->mas($ivaDeLaAlicuota);
        }

        return new self($neto, $iva, $filas);
    }

    public function neto(): Monto
    {
        return $this->neto;
    }

    public function iva(): Monto
    {
        return $this->iva;
    }

    /**
     * El total es siempre la suma de sus partes: no se guarda aparte, se
     * calcula, así no puede quedar distinto.
     */
    public function total(): Monto
    {
        return $this->neto->mas($this->iva);
    }

    /**
     * @return array<int, array{neto: Monto, iva: Monto}>
     */
    public function porAlicuota(): array
    {
        return $this->porAlicuota;
    }
}
