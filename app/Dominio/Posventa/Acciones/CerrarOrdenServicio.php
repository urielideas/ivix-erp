<?php

namespace App\Dominio\Posventa\Acciones;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Posventa\EstadoOrden;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Models\Posventa\OrdenServicio;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Cierra la orden y devuelve el equipo al cliente.
 *
 * Es una sola cosa: si se pudieran hacer por separado quedarían equipos
 * entregados con la orden abierta, o al revés.
 */
class CerrarOrdenServicio
{
    public function __construct(private readonly MoverSerie $mover) {}

    public function handle(
        OrdenServicio $orden,
        ?CarbonImmutable $fecha = null,
        ?string $diagnostico = null,
        ?string $trabajoRealizado = null,
        ?int $registradoPor = null,
    ): OrdenServicio {
        $fecha ??= CarbonImmutable::today();

        if (! $orden->estado->sePuedeCerrar()) {
            throw OrdenInvalida::todaviaNoSePuedeCerrar($orden->estado);
        }

        return DB::transaction(function () use (
            $orden, $fecha, $diagnostico, $trabajoRealizado, $registradoPor
        ): OrdenServicio {
            $rechazada = $orden->estado === EstadoOrden::Rechazada;

            $orden->estado = EstadoOrden::Entregada;
            $orden->entregada_el = $fecha;

            if ($diagnostico !== null) {
                $orden->diagnostico = $diagnostico;
            }

            if ($trabajoRealizado !== null) {
                $orden->trabajo_realizado = $trabajoRealizado;
            }

            $orden->save();

            $serie = $orden->serie;

            if ($serie !== null) {
                $this->mover->handle(
                    serie: $serie,
                    nuevo: EstadoSerie::Entregada,
                    motivo: $rechazada ? MotivoMovimiento::Devolucion : MotivoMovimiento::Devolucion,
                    tercero: Tercero::query()->find($orden->tercero_id),
                    fecha: $fecha,
                    origen: $orden,
                    registradoPor: $registradoPor,
                    notas: $trabajoRealizado ?? $diagnostico,
                );
            }

            return $orden->refresh();
        });
    }
}
