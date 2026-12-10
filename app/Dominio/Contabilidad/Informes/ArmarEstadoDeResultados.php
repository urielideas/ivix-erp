<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma el estado de resultados de un período.
 */
class ArmarEstadoDeResultados
{
    public function handle(
        Ejercicio $ejercicio,
        ?CarbonImmutable $desde = null,
        ?CarbonImmutable $hasta = null,
        Moneda $moneda = Moneda::Ars,
    ): EstadoDeResultados {
        $desde ??= CarbonImmutable::parse($ejercicio->desde);
        $hasta ??= CarbonImmutable::parse($ejercicio->hasta);

        $sumas = DB::table('asiento_renglones')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->where('asientos.ejercicio_id', $ejercicio->id)
            ->where('asientos.estado', EstadoAsiento::Registrado->value)

            // La refundición cierra las cuentas de resultado contra el
            // patrimonio. Si entrara, el resultado del ejercicio daría cero
            // justo cuando ya está calculado.
            ->whereIn('asientos.tipo', [TipoAsiento::Normal->value, TipoAsiento::Ajuste->value])

            // whereDate y no whereBetween: el cast guarda la fecha con hora,
            // así que comparar contra el texto deja afuera el último día.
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
            ->whereIn('id', $sumas->pluck('plan_cuenta_id'))
            ->get()
            ->keyBy('id');

        $ingresos = [];
        $gastos = [];

        foreach ($sumas as $suma) {
            $cuenta = $cuentas->get($suma->plan_cuenta_id);

            // Un cobro mueve plata de una cuenta a otra y no gana nada:
            // contarlo como ingreso mostraría una ganancia que no existe.
            if ($cuenta === null || ! $cuenta->tipo->esDeResultado()) {
                continue;
            }

            $debe = (int) $suma->total_debe;
            $haber = (int) $suma->total_haber;

            if ($cuenta->tipo === TipoCuenta::ResultadoPositivo) {
                // Un ingreso vive en el haber; lo del debe lo descuenta
                // (una devolución de venta, por ejemplo).
                $importe = Monto::centavosDe($haber - $debe, $moneda);

                if (! $importe->esCero()) {
                    $ingresos[] = new RenglonDeEstado($cuenta, $importe);
                }

                continue;
            }

            $importe = Monto::centavosDe($debe - $haber, $moneda);

            if (! $importe->esCero()) {
                $gastos[] = new RenglonDeEstado($cuenta, $importe);
            }
        }

        $porCodigo = static fn (RenglonDeEstado $a, RenglonDeEstado $b): int => strcmp($a->cuenta->codigo, $b->cuenta->codigo);

        usort($ingresos, $porCodigo);
        usort($gastos, $porCodigo);

        return new EstadoDeResultados(
            ingresos: $ingresos,
            gastos: $gastos,
            desde: $desde,
            hasta: $hasta,
            cero: Monto::centavosDe(0, $moneda),
        );
    }
}
