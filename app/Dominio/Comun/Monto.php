<?php

namespace App\Dominio\Comun;

use App\Dominio\Comun\Excepciones\MonedasDistintas;
use App\Dominio\Comun\Excepciones\MontoInvalido;

/**
 * Un importe de dinero, guardado como entero en la unidad mínima.
 *
 * Nunca usa coma flotante: `0,1 + 0,2` no da `0,3` en binario y en un
 * balance eso aparece como un descuadre de un centavo que nadie encuentra.
 */
final class Monto
{
    private function __construct(
        private readonly int $centavos,
        private readonly Moneda $moneda,
    ) {}

    /**
     * Desde un decimal escrito, como `'1234.56'`.
     *
     * Rechaza lo que traiga más decimales que la moneda en lugar de truncar:
     * truncar en silencio es la forma más barata de perder plata.
     *
     * @throws MontoInvalido
     */
    public static function de(string $cantidad, Moneda $moneda): self
    {
        $patron = sprintf('/^-?\d+(\.\d{1,%d})?$/', $moneda->decimales());

        if (preg_match($patron, $cantidad) !== 1) {
            throw MontoInvalido::cantidad($cantidad, $moneda);
        }

        $escala = bcpow('10', (string) $moneda->decimales());

        return new self((int) bcmul($cantidad, $escala, 0), $moneda);
    }

    /**
     * Desde la unidad mínima, como ya viene de la base.
     */
    public static function centavosDe(int $centavos, Moneda $moneda): self
    {
        return new self($centavos, $moneda);
    }

    public static function cero(Moneda $moneda): self
    {
        return new self(0, $moneda);
    }

    public function centavos(): int
    {
        return $this->centavos;
    }

    public function moneda(): Moneda
    {
        return $this->moneda;
    }

    /**
     * @throws MonedasDistintas
     */
    public function mas(self $otro): self
    {
        $this->exigirMismaMoneda($otro);

        return new self($this->centavos + $otro->centavos, $this->moneda);
    }

    /**
     * @throws MonedasDistintas
     */
    public function menos(self $otro): self
    {
        $this->exigirMismaMoneda($otro);

        return new self($this->centavos - $otro->centavos, $this->moneda);
    }

    public function negado(): self
    {
        return new self(-$this->centavos, $this->moneda);
    }

    public function esCero(): bool
    {
        return $this->centavos === 0;
    }

    public function esPositivo(): bool
    {
        return $this->centavos > 0;
    }

    public function esNegativo(): bool
    {
        return $this->centavos < 0;
    }

    public function igual(self $otro): bool
    {
        return $this->centavos === $otro->centavos
            && $this->moneda === $otro->moneda;
    }

    /**
     * Multiplica por un factor decimal escrito, como `'0.21'`.
     *
     * El redondeo es un argumento y no un detalle: quien hace la cuenta
     * decide, y queda escrito en el lugar donde se hace.
     *
     * @throws MontoInvalido
     */
    public function por(string $factor, Redondeo $redondeo = Redondeo::HaciaArriba): self
    {
        if (preg_match('/^-?\d+(\.\d+)?$/', $factor) !== 1) {
            throw MontoInvalido::factor($factor);
        }

        $decimales = mb_strlen(explode('.', $factor)[1] ?? '');
        $producto = bcmul((string) $this->centavos, $factor, $decimales);

        return new self(self::aEntero($producto, $redondeo), $this->moneda);
    }

    /**
     * Parte el importe en partes iguales, sin perder ni un centavo.
     *
     * Las partes suman el total exacto: el resto de la división se reparte
     * de a un centavo entre las primeras.
     *
     * @return list<self>
     *
     * @throws MontoInvalido
     */
    public function repartir(int $partes): array
    {
        if ($partes < 1) {
            throw MontoInvalido::partes($partes);
        }

        return $this->repartirEn(array_fill(0, $partes, 1));
    }

    /**
     * Reparte el importe en proporción a los pesos dados.
     *
     * Usa el método del resto mayor: reparte lo que sobra entre las partes
     * que quedaron más cerca del centavo siguiente. Garantiza que la suma de
     * las partes sea igual al total, que es lo que importa en una factura.
     *
     * @param  list<int>  $pesos
     * @return list<self>
     *
     * @throws MontoInvalido
     */
    public function repartirEn(array $pesos): array
    {
        $total = array_sum($pesos);

        if ($pesos === [] || $total === 0) {
            throw MontoInvalido::pesos($pesos);
        }

        $bases = [];
        $restos = [];

        foreach ($pesos as $i => $peso) {
            $numerador = $this->centavos * $peso;
            $bases[$i] = intdiv($numerador, $total);
            $restos[$i] = $numerador - ($bases[$i] * $total);
        }

        $faltante = $this->centavos - array_sum($bases);
        $paso = $faltante >= 0 ? 1 : -1;
        $orden = array_keys($restos);

        // El centavo que sobra va a las partes que quedaron más cerca del
        // siguiente; el índice desempata para que el reparto sea reproducible.
        usort($orden, static function (int $a, int $b) use ($restos, $paso): int {
            $comparacion = $paso === 1
                ? $restos[$b] <=> $restos[$a]
                : $restos[$a] <=> $restos[$b];

            return $comparacion !== 0 ? $comparacion : $a <=> $b;
        });

        foreach (array_slice($orden, 0, abs($faltante)) as $i) {
            $bases[$i] += $paso;
        }

        return array_map(
            fn (int $centavos): self => new self($centavos, $this->moneda),
            array_values($bases),
        );
    }

    /**
     * El importe como se escribe en castellano: `'1.234,56'`.
     *
     * Con enteros, no dividiendo por cien: un importe de catorce cifras
     * dividido en coma flotante pierde el último centavo, y es justo el que
     * se mira en una conciliación.
     */
    public function escrito(): string
    {
        $magnitud = abs($this->centavos);
        $decimales = $this->moneda->decimales();
        $escala = (int) bcpow('10', (string) $decimales);

        return sprintf(
            '%s%s,%0'.$decimales.'d',
            $this->centavos < 0 ? '-' : '',
            number_format(intdiv($magnitud, $escala), 0, ',', '.'),
            $magnitud % $escala,
        );
    }

    /**
     * El importe con el código de moneda adelante: `'ARS 1.234,56'`.
     */
    public function conMoneda(): string
    {
        return $this->moneda->value.' '.$this->escrito();
    }

    /**
     * Redondea un decimal escrito a entero, según el modo pedido.
     */
    private static function aEntero(string $valor, Redondeo $redondeo): int
    {
        $negativo = str_starts_with($valor, '-');
        [$entero, $fraccion] = array_pad(explode('.', ltrim($valor, '-'), 2), 2, '');

        if ($fraccion === '' || (int) $fraccion === 0) {
            return (int) ($negativo ? '-'.$entero : $entero);
        }

        $escala = mb_strlen($fraccion);
        $comparacion = bccomp('0.'.$fraccion, '0.5', $escala);

        $sube = match (true) {
            $comparacion > 0 => true,
            $comparacion < 0 => false,
            default => $redondeo === Redondeo::HaciaArriba || ((int) $entero % 2) === 1,
        };

        $magnitud = (int) $entero + ($sube ? 1 : 0);

        return $negativo ? -$magnitud : $magnitud;
    }

    /**
     * @throws MonedasDistintas
     */
    private function exigirMismaMoneda(self $otro): void
    {
        if ($this->moneda !== $otro->moneda) {
            throw MonedasDistintas::entre($this->moneda, $otro->moneda);
        }
    }
}
