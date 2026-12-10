<?php

namespace Database\Seeders;

use App\Dominio\Posventa\Acciones\RecibirEnServicio;
use App\Dominio\Posventa\EstadoOrden;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Serie;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Una orden de servicio abierta, para mirar el módulo funcionando.
 *
 * Entra por la acción real, así que mete el equipo al taller y congela la
 * cobertura igual que lo haría alguien usando la pantalla.
 */
class PosventaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $taller = Deposito::query()->where('codigo', 'TALLER')->first();
        $recibir = app(RecibirEnServicio::class);

        if ($taller === null) {
            return;
        }

        $enGarantia = Serie::query()->where('numero', 'GS140-2026-0001')->first();

        if ($enGarantia !== null) {
            $orden = $recibir->handle(
                serie: $enGarantia,
                deposito: $taller,
                fallaDeclarada: 'Hace un ruido fuerte en el cepillo lateral derecho y '.
                    'a veces frena solo en el medio del recorrido.',
                fecha: CarbonImmutable::parse('2026-04-02'),
            );

            $orden->pasarA(EstadoOrden::EnDiagnostico);
            $orden->diagnostico = 'Rodamiento del cepillo lateral con juego. '.
                'El frenado es el sensor de bordes sucio, no una falla.';
            $orden->save();
            $orden->pasarA(EstadoOrden::EsperandoRepuestos);
        }

        // Y una fuera de garantía, para ver los dos casos.
        $vencida = Serie::query()->where('numero', 'GS140-2026-0004')->first();

        if ($vencida !== null) {
            $recibir->handle(
                serie: $vencida,
                deposito: $taller,
                fallaDeclarada: 'No carga. El cliente dice que la dejó enchufada toda la noche.',
                fecha: CarbonImmutable::parse('2026-05-18'),
            );
        }
    }
}
