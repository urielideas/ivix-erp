<?php

namespace Database\Seeders;

use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Inventario\TipoProducto;
use App\Dominio\Ventas\AlicuotaIva;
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

        $gs140 = $this->producto('GS140', 'Robot de limpieza industrial GS140', TipoProducto::Bien, true, 12, 8_000_000_00);
        $gs80 = $this->producto('GS80', 'Robot de limpieza GS80', TipoProducto::Bien, true, 12, 5_200_000_00);
        $this->producto('CEP-GS140', 'Juego de cepillos GS140', TipoProducto::Repuesto, false, 3, 145_000_00);
        $this->producto('SRV-PREV', 'Service preventivo', TipoProducto::Servicio, false, 0, 320_000_00);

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

            // Que vuelva al taller lo hace PosventaDemoSeeder abriendo la
            // orden: un equipo está en el taller porque hay una orden, y
            // meterlo por afuera dejaría stock sin nada que lo explique.
        }

        if ($cliente !== null) {
            // Una vendida hace rato, para ver también el caso sin cobertura.
            $mover->handle(
                $series[3],
                EstadoSerie::Entregada,
                MotivoMovimiento::Entrega,
                tercero: $cliente,
                fecha: CarbonImmutable::parse('2025-01-15'),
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
        ?int $precioLista = null,
    ): Producto {
        return Producto::query()->firstOrCreate(
            ['codigo' => $codigo],
            [
                'nombre' => $nombre,
                'tipo' => $tipo,
                'lleva_serie' => $llevaSerie,
                'garantia_meses' => $garantiaMeses,
                'precio_lista' => $precioLista,
                'alicuota_iva' => AlicuotaIva::Veintiuno,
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
