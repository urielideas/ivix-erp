<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Models\Contabilidad\Ejercicio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma la posición de IVA de un período.
 *
 * Sale de las cuentas, no de los comprobantes: así incluye los ajustes
 * que se asientan a mano y no cuelgan de ninguna factura.
 */
class ArmarPosicionDeIva
{
    private const DEBITO = '2.1.02.001';

    private const CREDITO = '1.1.03.001';

    /** Retenciones y percepciones de IVA que le hicieron a IVIX. */
    private const SUFRIDO = ['1.1.03.002', '1.1.03.003'];

    public function handle(
        Ejercicio $ejercicio,
        ?CarbonImmutable $desde = null,
        ?CarbonImmutable $hasta = null,
        Moneda $moneda = Moneda::Ars,
    ): PosicionDeIva {
        $desde ??= CarbonImmutable::parse($ejercicio->desde);
        $hasta ??= CarbonImmutable::parse($ejercicio->hasta);

        // El débito es un pasivo: su saldo normal está en el haber. El
        // crédito y lo sufrido son activos: en el debe.
        $debito = $this->saldoDe([self::DEBITO], $ejercicio, $desde, $hasta, false, $moneda);
        $credito = $this->saldoDe([self::CREDITO], $ejercicio, $desde, $hasta, true, $moneda);
        $sufrido = $this->saldoDe(self::SUFRIDO, $ejercicio, $desde, $hasta, true, $moneda);

        return new PosicionDeIva($debito, $credito, $sufrido, $desde, $hasta);
    }

    /**
     * @param  list<string>  $codigos
     */
    private function saldoDe(
        array $codigos,
        Ejercicio $ejercicio,
        CarbonImmutable $desde,
        CarbonImmutable $hasta,
        bool $enDebe,
        Moneda $moneda,
    ): Monto {
        $suma = DB::table('asiento_renglones')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->join('plan_cuentas', 'plan_cuentas.id', '=', 'asiento_renglones.plan_cuenta_id')
            ->where('asientos.ejercicio_id', $ejercicio->id)
            ->where('asientos.estado', EstadoAsiento::Registrado->value)
            // whereBetween compararía contra la hora guardada y dejaría
            // afuera el último día del rango.
            ->whereDate('asientos.fecha', '>=', $desde->toDateString())
            ->whereDate('asientos.fecha', '<=', $hasta->toDateString())
            ->whereIn('plan_cuentas.codigo', $codigos)
            ->selectRaw('COALESCE(SUM(asiento_renglones.debe), 0) as d, COALESCE(SUM(asiento_renglones.haber), 0) as h')
            ->first();

        $neto = $enDebe
            ? (int) ($suma->d ?? 0) - (int) ($suma->h ?? 0)
            : (int) ($suma->h ?? 0) - (int) ($suma->d ?? 0);

        // Un saldo del lado contrario al normal no es negativo: es cero
        // para este cálculo, y lo que haya pasado se ve en el mayor.
        return Monto::centavosDe(max(0, $neto), $moneda);
    }
}
