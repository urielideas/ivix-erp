<?php

namespace App\Dominio\Inventario\Acciones;

use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\Excepciones\MovimientoInvalido;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Da de alta una unidad física: la primera vez que entra a la casa.
 */
class RecibirSerie
{
    public function handle(
        Producto $producto,
        string $numero,
        Deposito $deposito,
        ?CarbonImmutable $fecha = null,
        ?object $origen = null,
        ?int $registradoPor = null,
        ?string $notas = null,
    ): Serie {
        $numero = trim($numero);

        $this->validar($producto, $numero);

        return DB::transaction(function () use (
            $producto, $numero, $deposito, $fecha, $origen, $registradoPor, $notas
        ): Serie {
            $serie = Serie::query()->create([
                'producto_id' => $producto->id,
                'numero' => $numero,
                'estado' => EstadoSerie::EnStock,
                'deposito_id' => $deposito->id,
                'notas' => $notas,
            ]);

            $serie->movimientos()->create([
                'producto_id' => $producto->id,
                'motivo' => MotivoMovimiento::Recepcion,
                'estado_anterior' => null,
                'estado_nuevo' => EstadoSerie::EnStock,
                'deposito_destino_id' => $deposito->id,
                'cantidad' => 1,
                'fecha' => $fecha ?? CarbonImmutable::today(),
                'origen_type' => $origen !== null ? $origen::class : null,
                'origen_id' => $origen?->getKey(),
                'registrado_por' => $registradoPor,
            ]);

            return $serie->refresh();
        });
    }

    private function validar(Producto $producto, string $numero): void
    {
        if (! $producto->lleva_serie) {
            throw MovimientoInvalido::productoSinSerie($producto);
        }

        if ($numero === '') {
            throw MovimientoInvalido::serieRepetida($producto, '(vacío)');
        }

        $existe = Serie::query()
            ->where('producto_id', $producto->id)
            ->where('numero', $numero)
            ->exists();

        if ($existe) {
            throw MovimientoInvalido::serieRepetida($producto, $numero);
        }
    }
}
