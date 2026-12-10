<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Models\Contabilidad\AsientoRenglon;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma el libro mayor de una cuenta.
 */
class ArmarMayor
{
    public function handle(
        PlanCuenta $cuenta,
        Ejercicio $ejercicio,
        ?CarbonImmutable $desde = null,
        ?CarbonImmutable $hasta = null,
        Moneda $moneda = Moneda::Ars,
    ): Mayor {
        $desde ??= CarbonImmutable::parse($ejercicio->desde);
        $hasta ??= CarbonImmutable::parse($ejercicio->hasta);

        // Lo que había antes del período: sin esto el mayor arranca en cero
        // y miente sobre el estado de la cuenta.
        $antes = DB::table('asiento_renglones')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->where('asientos.ejercicio_id', $ejercicio->id)
            ->where('asientos.estado', EstadoAsiento::Registrado->value)
            ->where('asiento_renglones.plan_cuenta_id', $cuenta->id)
            ->whereDate('asientos.fecha', '<', $desde->toDateString())
            ->selectRaw('COALESCE(SUM(debe), 0) as d, COALESCE(SUM(haber), 0) as h')
            ->first();

        $corrido = (int) ($antes->d ?? 0) - (int) ($antes->h ?? 0);
        $saldoAnterior = Monto::centavosDe(abs($corrido), $moneda);
        $anteriorEnDebe = $corrido >= 0;

        // Por fecha y, dentro del mismo día, por el orden en que se
        // asentaron: el número de asiento es ese orden. Va en SQL y no en
        // la colección, que es donde están los índices.
        $renglones = AsientoRenglon::query()
            ->select('asiento_renglones.*')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->where('asiento_renglones.plan_cuenta_id', $cuenta->id)
            ->where('asientos.ejercicio_id', $ejercicio->id)
            ->where('asientos.estado', EstadoAsiento::Registrado->value)
            ->whereDate('asientos.fecha', '>=', $desde->toDateString())
            ->whereDate('asientos.fecha', '<=', $hasta->toDateString())
            ->orderBy('asientos.fecha')
            ->orderBy('asientos.numero')
            ->orderBy('asiento_renglones.orden')
            ->with('asiento')
            ->get();

        $movimientos = [];

        foreach ($renglones as $renglon) {
            $corrido += (int) $renglon->debe - (int) $renglon->haber;

            $movimientos[] = new MovimientoDeMayor(
                asiento: $renglon->asiento,
                debe: Monto::centavosDe((int) $renglon->debe, $moneda),
                haber: Monto::centavosDe((int) $renglon->haber, $moneda),
                saldo: Monto::centavosDe(abs($corrido), $moneda),
                saldoEnDebe: $corrido >= 0,
                detalle: $renglon->detalle,
            );
        }

        return new Mayor($cuenta, $movimientos, $saldoAnterior, $anteriorEnDebe, $desde, $hasta);
    }
}
