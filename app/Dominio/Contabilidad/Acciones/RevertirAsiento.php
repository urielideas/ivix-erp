<?php

namespace App\Dominio\Contabilidad\Acciones;

use App\Dominio\Contabilidad\Excepciones\ReversionInvalida;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Contabilidad\TipoAsiento;
use App\Models\Contabilidad\Asiento;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Contra-asienta un asiento registrado.
 *
 * Es la única forma de corregir contabilidad ya registrada: el libro es
 * append-only, así que un error no se borra, se da vuelta. Lo que pasó
 * queda, y al lado queda su corrección: eso es lo que hace auditable al
 * libro y lo que un botón de «editar» rompería en silencio.
 */
class RevertirAsiento
{
    public function __construct(
        private readonly RegistrarAsiento $registrarAsiento,
    ) {}

    public function handle(
        Asiento $asiento,
        ?CarbonImmutable $fecha = null,
        ?string $motivo = null,
        ?int $registradoPor = null,
    ): Asiento {
        $this->validar($asiento);

        // La reversión lleva su propia fecha: un error de mayo que se
        // descubre en agosto se corrige en agosto. Fecharla en mayo sería
        // reescribir un mes ya cerrado.
        $fecha ??= CarbonImmutable::today();

        return DB::transaction(function () use ($asiento, $fecha, $motivo, $registradoPor): Asiento {
            $reversion = $this->registrarAsiento->handle(
                ejercicio: $asiento->ejercicio,
                fecha: $fecha,
                concepto: $this->concepto($asiento, $motivo),
                moneda: $asiento->moneda,
                renglones: $this->alReves($asiento),
                origen: $asiento->origen,
                registradoPor: $registradoPor,
                tipo: TipoAsiento::Ajuste,
            );

            // Los dos quedan apuntándose. Con el vínculo de un solo lado,
            // desde el original no se vería que ya fue corregido y alguien
            // lo revertiría otra vez.
            $reversion->revierte_a_id = $asiento->id;
            $reversion->save();

            $asiento->revertido_por_id = $reversion->id;
            $asiento->save();

            return $reversion->refresh();
        });
    }

    private function validar(Asiento $asiento): void
    {
        if (! $asiento->estaRegistrado()) {
            throw ReversionInvalida::noEstaRegistrado($asiento);
        }

        if ($asiento->revierte_a_id !== null) {
            throw ReversionInvalida::esUnaReversion($asiento);
        }

        if ($asiento->revertido_por_id !== null) {
            throw ReversionInvalida::yaFueRevertido($asiento);
        }
    }

    /**
     * Los mismos renglones con el debe y el haber cambiados de lado.
     *
     * @return list<RenglonPedido>
     */
    private function alReves(Asiento $asiento): array
    {
        $alReves = [];

        foreach ($asiento->renglones as $renglon) {
            $importe = $renglon->importe($asiento->moneda);

            // Lo que estaba al debe va al haber, y al revés.
            $pedido = $renglon->esDelDebe()
                ? RenglonPedido::haberDe($renglon->cuenta, $importe)
                : RenglonPedido::debeDe($renglon->cuenta, $importe);

            $alReves[] = $renglon->detalle === null
                ? $pedido
                : $pedido->conDetalle($renglon->detalle);
        }

        return $alReves;
    }

    private function concepto(Asiento $asiento, ?string $motivo): string
    {
        $concepto = "Reversión del asiento {$asiento->numero} — {$asiento->concepto}";

        return $motivo === null ? $concepto : $concepto.' ('.$motivo.')';
    }
}
