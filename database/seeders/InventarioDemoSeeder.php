<?php

namespace Database\Seeders;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Inventario\TipoProducto;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Productos, depósitos y unidades para mirar el módulo funcionando.
 *
 * Las series entran por las acciones reales, así que si alguna regla se
 * rompiera este seeder fallaría.
 */
class InventarioDemoSeeder extends Seeder
{
    public function run(): void
    {
        $central = Deposito::query()->firstOrCreate(
            ['codigo' => 'CENTRAL'],
            ['nombre' => 'Depósito central', 'direccion' => 'Planta Pilar, Buenos Aires'],
        );

        $taller = Deposito::query()->firstOrCreate(
            ['codigo' => 'TALLER'],
            ['nombre' => 'Taller de service', 'direccion' => 'Planta Pilar, Buenos Aires'],
        );

        $gs140 = $this->producto('GS140', 'Robot de limpieza industrial GS140', TipoProducto::Bien, true, 12);
        $gs80 = $this->producto('GS80', 'Robot de limpieza GS80', TipoProducto::Bien, true, 12);
        $this->producto('CEP-GS140', 'Juego de cepillos GS140', TipoProducto::Repuesto, false, 3);
        $this->producto('SRV-PREV', 'Service preventivo', TipoProducto::Servicio, false, 0);

        $recibir = app(RecibirSerie::class);
        $mover = app(MoverSerie::class);
        $cliente = Tercero::query()->where('razon_social', 'like', '%')->first();

        $series = [];

        foreach (['GS140-2026-0001', 'GS140-2026-0002', 'GS140-2026-0003', 'GS140-2026-0004'] as $i => $numero) {
            $series[] = $recibir->handle(
                $gs140,
                $numero,
                $central,
                CarbonImmutable::parse('2026-02-10'),
            );
        }

        $recibir->handle($gs80, 'GS80-2026-0001', $central, CarbonImmutable::parse('2026-02-10'));

        if ($cliente !== null) {
            // Vendida: queda en poder del cliente, con garantía corriendo.
            $mover->handle(
                $series[0],
                EstadoSerie::Entregada,
                MotivoMovimiento::Entrega,
                tercero: $cliente,
                fecha: CarbonImmutable::parse('2026-03-05'),
            );

            // Y volvió al taller por una falla.
            $mover->handle(
                $series[0]->fresh(),
                EstadoSerie::EnServicio,
                MotivoMovimiento::IngresoPorServicio,
                deposito: $taller,
                fecha: CarbonImmutable::parse('2026-04-02'),
                notas: 'Ruido en el motor del cepillo lateral.',
            );
        }

        // Una reservada, para que se vea la diferencia entre estar en casa y
        // estar disponible.
        $mover->handle(
            $series[1],
            EstadoSerie::Reservada,
            MotivoMovimiento::Reserva,
            fecha: CarbonImmutable::parse('2026-04-10'),
            notas: 'Comprometida en el pedido de abril.',
        );
    }

    private function producto(
        string $codigo,
        string $nombre,
        TipoProducto $tipo,
        bool $llevaSerie,
        int $garantiaMeses,
    ): Producto {
        return Producto::query()->firstOrCreate(
            ['codigo' => $codigo],
            [
                'nombre' => $nombre,
                'tipo' => $tipo,
                'lleva_serie' => $llevaSerie,
                'garantia_meses' => $garantiaMeses,
                'cuenta_venta_id' => $this->cuenta('4.1.01.001'),
                'cuenta_costo_id' => $this->cuenta('5.1.01.001'),
                'cuenta_stock_id' => $this->cuenta('1.1.04.001'),
            ],
        );
    }

    private function cuenta(string $codigo): ?int
    {
        return PlanCuenta::query()->where('codigo', $codigo)->value('id');
    }
}
