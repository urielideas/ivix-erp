<?php

namespace App\Dominio\Contabilidad\Acciones;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Excepciones\AperturaInvalida;
use App\Dominio\Contabilidad\SaldoDeApertura;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use Illuminate\Support\Facades\DB;

/**
 * Carga los saldos con los que arranca el ejercicio.
 *
 * Es el asiento número uno y entra por la misma puerta que todos los demás,
 * así que cumple las mismas reglas. Lo que agrega esta acción son las que
 * solo valen para una apertura: va primero, no lleva cuentas de resultado, y
 * cada cuenta aparece una sola vez.
 */
class CargarSaldosDeApertura
{
    public function __construct(private readonly RegistrarAsiento $registrar) {}

    /**
     * @param  list<SaldoDeApertura>  $saldos
     */
    public function handle(
        Ejercicio $ejercicio,
        array $saldos,
        ?string $concepto = null,
        ?int $cargadoPor = null,
    ): Asiento {
        $this->validar($ejercicio, $saldos);

        return DB::transaction(fn (): Asiento => $this->registrar->handle(
            ejercicio: $ejercicio,
            fecha: $ejercicio->desde,
            concepto: $concepto ?? 'Asiento de apertura — saldos del sistema anterior',
            moneda: Moneda::Ars,
            renglones: array_map(
                fn (SaldoDeApertura $saldo) => $saldo->comoRenglon(),
                $saldos,
            ),
            registradoPor: $cargadoPor,
            tipo: TipoAsiento::Apertura,
        ));
    }

    /**
     * @param  list<SaldoDeApertura>  $saldos
     */
    private function validar(Ejercicio $ejercicio, array $saldos): void
    {
        if ($saldos === []) {
            throw AperturaInvalida::vacia();
        }

        $cuantos = $ejercicio->asientos()->count();

        if ($cuantos > 0) {
            throw AperturaInvalida::ejercicioConMovimientos($cuantos);
        }

        $vistas = [];
        $debe = Monto::cero(Moneda::Ars);
        $haber = Monto::cero(Moneda::Ars);

        foreach ($saldos as $saldo) {
            if ($saldo->cuenta->tipo->esDeResultado()) {
                throw AperturaInvalida::cuentaDeResultado($saldo->cuenta);
            }

            if ($saldo->monto->esCero()) {
                throw AperturaInvalida::saldoEnCero($saldo->cuenta);
            }

            if (isset($vistas[$saldo->cuenta->codigo])) {
                throw AperturaInvalida::cuentaRepetida($saldo->cuenta);
            }

            $vistas[$saldo->cuenta->codigo] = true;

            if ($saldo->alDebe) {
                $debe = $debe->mas($saldo->monto);
            } else {
                $haber = $haber->mas($saldo->monto);
            }
        }

        // El descuadre lo detectaría igual RegistrarAsiento, pero acá se dice
        // cuánto falta y de qué lado: buscar un centavo entre doscientas
        // cuentas a ojo es una tarde perdida.
        if (! $debe->igual($haber)) {
            throw AperturaInvalida::noCuadra($debe, $haber);
        }
    }
}
