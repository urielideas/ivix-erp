<?php

namespace App\Dominio\Inventario\Acciones;

use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\Excepciones\MovimientoInvalido;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Serie;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mueve una unidad física: la única puerta por la que cambia de estado.
 *
 * Escribe el movimiento y actualiza la serie en la misma transacción. Si se
 * hicieran por separado, un fallo en el medio dejaría la ficha diciendo una
 * cosa y la historia otra, y no habría forma de saber cuál tiene razón.
 */
class MoverSerie
{
    public function handle(
        Serie $serie,
        EstadoSerie $nuevo,
        MotivoMovimiento $motivo,
        ?Deposito $deposito = null,
        ?Tercero $tercero = null,
        ?CarbonImmutable $fecha = null,
        ?object $origen = null,
        ?int $registradoPor = null,
        ?string $notas = null,
    ): Serie {
        $anterior = $serie->estado;

        $this->validar($serie, $nuevo, $deposito, $tercero);

        return DB::transaction(function () use (
            $serie, $anterior, $nuevo, $motivo, $deposito, $tercero, $fecha,
            $origen, $registradoPor, $notas
        ): Serie {
            $origenDeposito = $serie->deposito_id;
            $fecha ??= CarbonImmutable::today();

            $serie->movimientos()->create([
                'producto_id' => $serie->producto_id,
                'motivo' => $motivo,
                'estado_anterior' => $anterior,
                'estado_nuevo' => $nuevo,
                'deposito_origen_id' => $origenDeposito,
                'deposito_destino_id' => $deposito?->id,
                'tercero_id' => $tercero?->id,
                'cantidad' => 1,
                'fecha' => $fecha,
                'origen_type' => $origen !== null ? $origen::class : null,
                'origen_id' => $origen?->getKey(),
                'registrado_por' => $registradoPor,
                'notas' => $notas,
            ]);

            $serie->estado = $nuevo;

            // Una unidad entregada no ocupa depósito nuestro. Una que sigue
            // en casa se queda donde está si no le dicen otra cosa: reservar
            // no la mueve de lugar.
            $serie->deposito_id = $nuevo->estaEnCasa()
                ? ($deposito?->id ?? $origenDeposito)
                : null;

            if ($tercero !== null) {
                $serie->tercero_id = $tercero->id;
            }

            if ($nuevo === EstadoSerie::Entregada && $serie->entregada_el === null) {
                $serie->entregada_el = $fecha;
                $serie->garantia_hasta = $this->garantiaHasta($serie, $fecha);
            }

            $serie->save();

            return $serie->refresh();
        });
    }

    private function validar(
        Serie $serie,
        EstadoSerie $nuevo,
        ?Deposito $deposito,
        ?Tercero $tercero,
    ): void {
        $anterior = $serie->estado;

        // Un traslado no cambia de estado, así que el ciclo de vida no lo
        // cubre: lo que se controla es que efectivamente mueva algo.
        if ($anterior === $nuevo) {
            if ($nuevo->estaEnCasa() && $deposito !== null && $deposito->id !== $serie->deposito_id) {
                return;
            }

            throw $deposito !== null
                ? MovimientoInvalido::mismoDeposito($deposito)
                : MovimientoInvalido::pasoNoPermitido($anterior, $nuevo);
        }

        if (! $anterior->puedePasarA($nuevo)) {
            throw MovimientoInvalido::pasoNoPermitido($anterior, $nuevo);
        }

        // Solo hace falta decir el depósito cuando la unidad entra desde
        // afuera. Si ya estaba acá, se queda donde está; pedirlo de nuevo es
        // pedir que lo repitan y que alguna vez lo repitan mal.
        if ($nuevo->estaEnCasa() && $deposito === null && $serie->deposito_id === null) {
            throw MovimientoInvalido::faltaElDeposito($nuevo);
        }

        if ($nuevo === EstadoSerie::Entregada && $tercero === null && $serie->tercero_id === null) {
            throw MovimientoInvalido::faltaElTercero();
        }
    }

    /**
     * La garantía se cuenta desde la entrega, con los meses del producto.
     * Sin meses no hay garantía: no se inventa una por las dudas.
     */
    private function garantiaHasta(Serie $serie, CarbonImmutable $entrega): ?CarbonImmutable
    {
        $meses = $serie->producto->garantia_meses;

        return $meses > 0 ? $entrega->addMonths($meses) : null;
    }
}
