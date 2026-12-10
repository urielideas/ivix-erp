<?php

namespace App\Dominio\Contabilidad\Informes;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Arma el estado de situación patrimonial a una fecha.
 */
class ArmarSituacionPatrimonial
{
    public function __construct(
        private readonly ArmarEstadoDeResultados $resultados,
    ) {}

    public function handle(
        Ejercicio $ejercicio,
        ?CarbonImmutable $alDia = null,
        Moneda $moneda = Moneda::Ars,
    ): SituacionPatrimonial {
        $alDia ??= CarbonImmutable::parse($ejercicio->hasta);
        $desde = CarbonImmutable::parse($ejercicio->desde);

        // La situación es a una fecha, no de un período: acumula desde el
        // primer día del ejercicio. Un activo no «pasa» como pasa una venta.
        $sumas = DB::table('asiento_renglones')
            ->join('asientos', 'asientos.id', '=', 'asiento_renglones.asiento_id')
            ->where('asientos.ejercicio_id', $ejercicio->id)
            ->where('asientos.estado', EstadoAsiento::Registrado->value)
            ->whereDate('asientos.fecha', '<=', $alDia->toDateString())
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

        $activo = [];
        $pasivo = [];
        $patrimonio = [];

        foreach ($sumas as $suma) {
            $cuenta = $cuentas->get($suma->plan_cuenta_id);

            // Las de resultado van resumidas en una línea del patrimonio, no
            // una por una: el estado diría dos veces la misma ganancia.
            if ($cuenta === null || $cuenta->tipo->esDeResultado()) {
                continue;
            }

            $saldo = (int) $suma->total_debe - (int) $suma->total_haber;

            if ($saldo === 0) {
                continue;
            }

            /*
             * Una regularizadora se queda en el rubro que corrige, restando.
             *
             * La amortización acumulada tiene saldo acreedor por naturaleza,
             * pero no es una deuda: es cuánto del bien ya se consumió.
             * Mandarla al pasivo infla los dos lados por el mismo importe
             * —el total cuadra igual— y muestra una empresa que tiene más y
             * debe más de lo que es.
             */
            if ($cuenta->regularizadora) {
                $renglon = new RenglonDeEstado($cuenta, Monto::centavosDe($saldo, $moneda));

                match ($cuenta->tipo) {
                    TipoCuenta::Activo => $activo[] = $renglon,
                    TipoCuenta::PatrimonioNeto => $patrimonio[] = $renglon,
                    default => $pasivo[] = new RenglonDeEstado(
                        $cuenta,
                        Monto::centavosDe(-$saldo, $moneda),
                    ),
                };

                continue;
            }

            // En las demás el lado del saldo manda sobre el tipo de cuenta:
            // un banco girado en descubierto es un pasivo, no un activo
            // negativo.
            if ($saldo > 0) {
                $activo[] = new RenglonDeEstado($cuenta, Monto::centavosDe($saldo, $moneda));

                continue;
            }

            $importe = Monto::centavosDe(-$saldo, $moneda);

            if ($cuenta->tipo === TipoCuenta::PatrimonioNeto) {
                $patrimonio[] = new RenglonDeEstado($cuenta, $importe);

                continue;
            }

            $pasivo[] = new RenglonDeEstado($cuenta, $importe);
        }

        $porCodigo = static fn (RenglonDeEstado $a, RenglonDeEstado $b): int => strcmp($a->cuenta->codigo, $b->cuenta->codigo);

        usort($activo, $porCodigo);
        usort($pasivo, $porCodigo);
        usort($patrimonio, $porCodigo);

        return new SituacionPatrimonial(
            activo: $activo,
            pasivo: $pasivo,
            patrimonio: $patrimonio,
            resultadoDelEjercicio: $this->resultados
                ->handle($ejercicio, $desde, $alDia, $moneda)
                ->resultado(),
            alDia: $alDia,
            cero: Monto::centavosDe(0, $moneda),
        );
    }
}
