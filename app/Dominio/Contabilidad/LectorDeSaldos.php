<?php

namespace App\Dominio\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\PlanCuenta;

/**
 * Lee el archivo de saldos que exporta el sistema anterior.
 *
 * Tres columnas: código de cuenta, debe y haber. Acepta punto y coma o coma
 * como separador de columnas, con o sin encabezado.
 *
 * No carga nada: devuelve lo que entendió y la lista de problemas, para que
 * se puedan mirar antes de tocar la contabilidad.
 */
class LectorDeSaldos
{
    public function __construct(private readonly FormatoDecimal $formato = FormatoDecimal::Coma) {}

    public function leer(string $contenido): LecturaDeSaldos
    {
        $cuentas = PlanCuenta::query()->get()->keyBy('codigo');
        $saldos = [];
        $errores = [];
        $renglon = 0;

        foreach ($this->renglonesDe($contenido) as $campos) {
            $renglon++;

            [$codigo, $debe, $haber] = $campos;

            $cuenta = $cuentas->get($codigo);

            if ($cuenta === null) {
                $errores[] = "Renglón {$renglon}: la cuenta «{$codigo}» no está en el plan.";

                continue;
            }

            $montoDebe = $this->montoDe($debe, $renglon, 'debe', $errores);
            $montoHaber = $this->montoDe($haber, $renglon, 'haber', $errores);

            if ($montoDebe === null || $montoHaber === null) {
                continue;
            }

            if (! $montoDebe->esCero() && ! $montoHaber->esCero()) {
                $errores[] = "Renglón {$renglon}: «{$codigo}» trae importe en las dos columnas. ".
                    'Sumarlas o restarlas por nuestra cuenta sería inventar un saldo.';

                continue;
            }

            // Una cuenta en cero no es un error: el sistema viejo las exporta
            // igual. Se ignora en vez de frenar la importación entera.
            if ($montoDebe->esCero() && $montoHaber->esCero()) {
                continue;
            }

            $saldos[] = $this->saldoDe($cuenta, $montoDebe, $montoHaber);
        }

        // Con un solo problema no se carga nada: un balance a medias es peor
        // que ninguno, porque parece cargado.
        return new LecturaDeSaldos($errores === [] ? $saldos : [], $errores);
    }

    /**
     * Un importe negativo no es un error: es el mismo saldo del otro lado.
     */
    private function saldoDe(PlanCuenta $cuenta, Monto $debe, Monto $haber): SaldoDeApertura
    {
        if (! $debe->esCero()) {
            return $debe->esNegativo()
                ? SaldoDeApertura::acreedor($cuenta, $debe->negado())
                : SaldoDeApertura::deudor($cuenta, $debe);
        }

        return $haber->esNegativo()
            ? SaldoDeApertura::deudor($cuenta, $haber->negado())
            : SaldoDeApertura::acreedor($cuenta, $haber);
    }

    /**
     * @param  list<string>  $errores
     */
    private function montoDe(string $texto, int $renglon, string $columna, array &$errores): ?Monto
    {
        $texto = trim($texto);

        if ($texto === '') {
            return Monto::cero(Moneda::Ars);
        }

        $limpio = str_replace(
            [$this->formato->separadorDeMiles(), ' ', "\u{a0}"],
            '',
            $texto,
        );
        $limpio = str_replace($this->formato->separadorDecimal(), '.', $limpio);

        try {
            return Monto::de($limpio, Moneda::Ars);
        } catch (\Throwable) {
            $errores[] = "Renglón {$renglon}: no se entiende «{$texto}» como importe ".
                "en la columna {$columna}.";

            return null;
        }
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function renglonesDe(string $contenido): array
    {
        $renglones = [];
        $separador = $this->separadorDeColumnas($contenido);

        foreach (preg_split('/\r\n|\r|\n/', $contenido) ?: [] as $linea) {
            $linea = trim($linea);

            if ($linea === '') {
                continue;
            }

            $campos = array_map('trim', explode($separador, $linea));
            $codigo = $campos[0] ?? '';

            // El encabezado, si lo hay: no empieza con un dígito.
            if ($renglones === [] && ! preg_match('/^\d/', $codigo)) {
                continue;
            }

            $renglones[] = [$codigo, $campos[1] ?? '', $campos[2] ?? ''];
        }

        return $renglones;
    }

    /**
     * Con coma decimal el separador de columnas es el punto y coma, porque la
     * coma ya está tomada. Con punto decimal puede ser cualquiera de los dos.
     */
    private function separadorDeColumnas(string $contenido): string
    {
        if ($this->formato === FormatoDecimal::Coma) {
            return ';';
        }

        return str_contains($contenido, ';') ? ';' : ',';
    }
}
