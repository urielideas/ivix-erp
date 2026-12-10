<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma el balance de sumas y saldos de un período.
 */
class ArmarBalance
{
    public function handle(
        Ejercicio $ejercicio,
        ?CarbonImmutable $desde = null,
        ?CarbonImmutable $hasta = null,
        Moneda $moneda = Moneda::Ars,
    ): Balance {
        $desde ??= CarbonImmutable::parse($ejercicio->desde);
        $hasta ??= CarbonImmutable::parse($ejercicio->hasta);

        $sumas = DB::table('asiento_renglones')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->where('asientos.ejercicio_id', $ejercicio->id)
            // Un borrador todavía no tiene efecto contable: sumarlo haría
            // que el balance muestre plata que nadie asentó.
            ->where('asientos.estado', EstadoAsiento::Registrado->value)
            // whereBetween compararía contra la hora guardada y dejaría
            // afuera el último día del rango.
            ->whereDate('asientos.fecha', '>=', $desde->toDateString())
            ->whereDate('asientos.fecha', '<=', $hasta->toDateString())
            ->groupBy('asiento_renglones.plan_cuenta_id')
            ->select(
                'asiento_renglones.plan_cuenta_id',
                DB::raw('SUM(asiento_renglones.debe) as total_debe'),
                DB::raw('SUM(asiento_renglones.haber) as total_haber'),
            )
            ->get();

        $cuentas = PlanCuenta::query()
            ->whereIn('id', $sumas->pluck('plan_cuenta_id')->all())
            ->get()
            ->keyBy('id');

        $renglones = [];

        foreach ($sumas as $suma) {
            $cuenta = $cuentas->get($suma->plan_cuenta_id);

            if ($cuenta === null) {
                continue;
            }

            $renglones[] = new RenglonDeBalance(
                cuenta: $cuenta,
                debe: Monto::centavosDe((int) $suma->total_debe, $moneda),
                haber: Monto::centavosDe((int) $suma->total_haber, $moneda),
            );
        }

        usort(
            $renglones,
            fn (RenglonDeBalance $a, RenglonDeBalance $b): int => strcmp($a->cuenta->codigo, $b->cuenta->codigo),
        );

        return new Balance($renglones, $desde, $hasta, $moneda);
    }
}
