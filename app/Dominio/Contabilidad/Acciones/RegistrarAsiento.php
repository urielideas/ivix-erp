<?php

namespace App\Dominio\Contabilidad\Acciones;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Dominio\Contabilidad\Excepciones\AsientoInvalido;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Asienta un hecho económico en el Libro Diario.
 *
 * Es la única puerta por la que entra un asiento, venga de una carga a mano o
 * de un comprobante. Todo lo que registra queda balanceado al centavo, y
 * nada de lo que registra se puede modificar después.
 */
class RegistrarAsiento
{
    /**
     * @param  list<RenglonPedido>  $renglones
     *
     * @throws AsientoInvalido
     */
    public function handle(
        Ejercicio $ejercicio,
        CarbonImmutable $fecha,
        string $concepto,
        Moneda $moneda,
        array $renglones,
        ?object $origen = null,
        ?int $registradoPor = null,
        TipoAsiento $tipo = TipoAsiento::Normal,
    ): Asiento {
        $this->validar($ejercicio, $fecha, $moneda, $renglones);

        return DB::transaction(function () use (
            $ejercicio,
            $fecha,
            $concepto,
            $moneda,
            $renglones,
            $origen,
            $registradoPor,
            $tipo,
        ): Asiento {
            $asiento = Asiento::query()->create([
                'ejercicio_id' => $ejercicio->id,
                'numero' => $this->proximoNumero($ejercicio),
                'fecha' => $fecha,
                'concepto' => $concepto,
                'moneda' => $moneda,
                'tipo' => $tipo,
                'estado' => EstadoAsiento::Registrado,
                'origen_type' => $origen !== null ? $origen::class : null,
                'origen_id' => $origen?->getKey(),
                'registrado_at' => CarbonImmutable::now(),
                'registrado_por' => $registradoPor,
            ]);

            foreach ($renglones as $orden => $pedido) {
                $asiento->renglones()->create([
                    'orden' => $orden + 1,
                    'plan_cuenta_id' => $pedido->cuenta->id,
                    'debe' => $pedido->alDebe ? $pedido->importe->centavos() : 0,
                    'haber' => $pedido->alDebe ? 0 : $pedido->importe->centavos(),
                    'importe_origen' => $pedido->importeOrigen?->centavos(),
                    'moneda_origen' => $pedido->importeOrigen?->moneda()->value,
                    'cotizacion' => $pedido->cotizacion,
                    'detalle' => $pedido->detalle,
                ]);
            }

            return $asiento->load('renglones');
        });
    }

    /**
     * Reserva el próximo número del ejercicio.
     *
     * Bloquea la fila del ejercicio dentro de la transacción: sin eso, dos
     * cargas simultáneas toman el mismo número y una de las dos se cae contra
     * el índice único, o peor, queda un salto en el Libro Diario.
     */
    private function proximoNumero(Ejercicio $ejercicio): int
    {
        $bloqueado = Ejercicio::query()
            ->whereKey($ejercicio->id)
            ->lockForUpdate()
            ->firstOrFail();

        $numero = $bloqueado->ultimo_asiento + 1;
        $bloqueado->update(['ultimo_asiento' => $numero]);

        return $numero;
    }

    /**
     * @param  list<RenglonPedido>  $renglones
     *
     * @throws AsientoInvalido
     */
    private function validar(
        Ejercicio $ejercicio,
        CarbonImmutable $fecha,
        Moneda $moneda,
        array $renglones,
    ): void {
        if (! $ejercicio->estaAbierto()) {
            throw AsientoInvalido::ejercicioCerrado($ejercicio);
        }

        if (! $ejercicio->contiene($fecha)) {
            throw AsientoInvalido::fechaFueraDelEjercicio($fecha, $ejercicio);
        }

        if (count($renglones) < 2) {
            throw AsientoInvalido::sinRenglonesSuficientes(count($renglones));
        }

        $periodo = Periodo::query()
            ->where('ejercicio_id', $ejercicio->id)
            ->queContiene($fecha)
            ->first();

        if ($periodo?->estaCerrado()) {
            throw AsientoInvalido::periodoCerrado($fecha);
        }

        $debe = Monto::cero($moneda);
        $haber = Monto::cero($moneda);

        foreach ($renglones as $pedido) {
            if ($pedido->importe->moneda() !== $moneda) {
                throw AsientoInvalido::monedasMezcladas();
            }

            if (! $pedido->cuenta->aceptaImputacion()) {
                throw AsientoInvalido::cuentaNoImputable($pedido->cuenta);
            }

            if (! $pedido->importe->esPositivo()) {
                throw AsientoInvalido::importeNoPositivo($pedido->cuenta, $pedido->importe);
            }

            if ($pedido->alDebe) {
                $debe = $debe->mas($pedido->importe);
            } else {
                $haber = $haber->mas($pedido->importe);
            }
        }

        if (! $debe->igual($haber)) {
            throw AsientoInvalido::descuadrado($debe, $haber);
        }
    }
}
