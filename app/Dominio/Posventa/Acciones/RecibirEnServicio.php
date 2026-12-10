<?php

namespace App\Dominio\Posventa\Acciones;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Posventa\EstadoOrden;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Serie;
use App\Models\Posventa\OrdenServicio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Recibe un equipo en el taller y abre su orden de servicio.
 *
 * Las dos cosas pasan juntas: el equipo está en el taller porque hay una
 * orden, y hay una orden porque el equipo está en el taller. Si se pudieran
 * hacer por separado habría equipos en el taller sin orden que los explique.
 */
class RecibirEnServicio
{
    public function __construct(private readonly MoverSerie $mover) {}

    public function handle(
        Serie $serie,
        Deposito $deposito,
        string $fallaDeclarada,
        ?CarbonImmutable $fecha = null,
        ?int $recibidaPor = null,
        ?string $notas = null,
    ): OrdenServicio {
        $fecha ??= CarbonImmutable::today();

        $this->validar($serie);

        return DB::transaction(function () use (
            $serie, $deposito, $fallaDeclarada, $fecha, $recibidaPor, $notas
        ): OrdenServicio {
            $orden = OrdenServicio::query()->create([
                'numero' => $this->proximoNumero(),
                'serie_id' => $serie->id,
                'producto_id' => $serie->producto_id,
                'tercero_id' => $serie->tercero_id,
                'deposito_id' => $deposito->id,
                'estado' => EstadoOrden::Recibida,

                // Congelada acá. La garantía se vence mientras el equipo está
                // en el taller, y una reparación aceptada como cubierta no
                // puede dejar de estarlo porque el papelerío tardó.
                'en_garantia' => $serie->enGarantia($fecha),
                'garantia_al_recibir' => $serie->garantia_hasta,

                'recibida_el' => $fecha,
                'falla_declarada' => $fallaDeclarada,
                'notas' => $notas,
                'recibida_por' => $recibidaPor,
            ]);

            $this->mover->handle(
                serie: $serie,
                nuevo: EstadoSerie::EnServicio,
                motivo: MotivoMovimiento::IngresoPorServicio,
                deposito: $deposito,
                fecha: $fecha,
                origen: $orden,
                registradoPor: $recibidaPor,
                notas: $fallaDeclarada,
            );

            return $orden->refresh();
        });
    }

    private function validar(Serie $serie): void
    {
        // Primero la orden abierta: una unidad que ya está en el taller
        // tampoco está en el cliente, y decirle eso a quien la trae manda a
        // buscar el problema donde no está.
        $abierta = OrdenServicio::query()
            ->where('serie_id', $serie->id)
            ->abiertas()
            ->first();

        if ($abierta !== null) {
            throw OrdenInvalida::yaTieneUnaAbierta($abierta);
        }

        if ($serie->estado !== EstadoSerie::Entregada || $serie->tercero_id === null) {
            throw OrdenInvalida::noEstaEnElCliente($serie);
        }
    }

    private function proximoNumero(): string
    {
        $ultimo = (int) str_replace(
            'OS-',
            '',
            (string) OrdenServicio::query()->lockForUpdate()->max('numero'),
        );

        return 'OS-'.str_pad((string) ($ultimo + 1), 5, '0', STR_PAD_LEFT);
    }
}
