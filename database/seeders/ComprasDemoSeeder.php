<?php

namespace Database\Seeders;

use App\Dominio\Compras\Acciones\RegistrarFacturaDeCompra;
use App\Dominio\Compras\Percepcion;
use App\Dominio\Compras\RenglonComprado;
use App\Dominio\Compras\TipoPercepcion;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Compras\FacturaCompra;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Dos compras de ejemplo, una de cada clase.
 *
 * La del exterior y la local van a cuentas distintas, y la local trae
 * percepciones: son los dos casos que conviene tener a la vista.
 */
class ComprasDemoSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(RegistrarFacturaDeCompra::class);

        $delExterior = Tercero::query()
            ->where('razon_social', 'like', 'Gausium%')
            ->first();

        $robot = Producto::query()->where('codigo', 'GS140')->first();

        if ($delExterior !== null && $robot !== null && ! $this->yaEsta($delExterior, '0012', 7725)) {
            $registrar->handle(
                tipo: TipoComprobante::Factura,
                proveedor: $delExterior,
                letra: LetraComprobante::E,
                puntoVenta: '0012',
                numero: 7725,
                fecha: CarbonImmutable::today()->subDays(45),
                renglones: [
                    new RenglonComprado(
                        cantidad: '2',
                        precioUnitario: Monto::de('4800000.00', Moneda::Ars),
                        alicuota: AlicuotaIva::Veintiuno,
                        producto: $robot,
                    ),
                ],
                venceEl: CarbonImmutable::today()->addDays(15),
            );
        }

        $local = Tercero::query()
            ->where('razon_social', 'like', 'Taller Mecánico Rivadavia%')
            ->first();

        $mantenimiento = PlanCuenta::query()->where('codigo', '5.3.03.004')->first();

        if ($local !== null && $mantenimiento !== null && ! $this->yaEsta($local, '0004', 1193)) {
            $registrar->handle(
                tipo: TipoComprobante::Factura,
                proveedor: $local,
                letra: LetraComprobante::A,
                puntoVenta: '0004',
                numero: 1193,
                fecha: CarbonImmutable::today()->subDays(12),
                renglones: [
                    new RenglonComprado(
                        cantidad: '1',
                        precioUnitario: Monto::de('185000.00', Moneda::Ars),
                        alicuota: AlicuotaIva::Veintiuno,
                        producto: null,
                        cuenta: $mantenimiento,
                        detalle: 'Servicio de puesta a punto',
                    ),
                ],
                percepciones: [
                    Percepcion::de(TipoPercepcion::Iibb, Monto::de('5550.00', Moneda::Ars)),
                    Percepcion::de(TipoPercepcion::Iva, Monto::de('5550.00', Moneda::Ars)),
                ],
                venceEl: CarbonImmutable::today()->addDays(3),
            );
        }
    }

    private function yaEsta(Tercero $proveedor, string $puntoVenta, int $numero): bool
    {
        return FacturaCompra::query()
            ->where('tercero_id', $proveedor->id)
            ->where('punto_venta', $puntoVenta)
            ->where('numero', $numero)
            ->exists();
    }
}
