<?php

namespace Database\Seeders;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\CargarSaldosDeApertura;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\EstadoEjercicio;
use App\Dominio\Contabilidad\EstadoPeriodo;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Contabilidad\SaldoDeApertura;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\Periodo;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para mirar el sistema funcionando en desarrollo.
 *
 * Los asientos no se insertan: se registran con la misma acción que usa el
 * resto del sistema, así que si alguno estuviera descuadrado este seeder
 * fallaría en lugar de dejar un Libro Diario que no cierra.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $ejercicio = Ejercicio::query()->updateOrCreate(
            ['numero' => 1],
            [
                'desde' => CarbonImmutable::create(2026, 1, 1),
                'hasta' => CarbonImmutable::create(2026, 12, 31),
                'estado' => EstadoEjercicio::Abierto,
            ],
        );

        for ($mes = 1; $mes <= 12; $mes++) {
            $desde = CarbonImmutable::create(2026, $mes, 1);

            Periodo::query()->updateOrCreate(
                ['ejercicio_id' => $ejercicio->id, 'desde' => $desde],
                ['hasta' => $desde->endOfMonth()->startOfDay(), 'estado' => EstadoPeriodo::Abierto],
            );
        }

        if ($ejercicio->asientos()->exists()) {
            return;
        }

        $this->cargarLaApertura($ejercicio);

        $registrar = app(RegistrarAsiento::class);

        foreach ($this->movimientos() as [$fecha, $concepto, $renglones]) {
            $registrar->handle(
                ejercicio: $ejercicio,
                fecha: $fecha,
                concepto: $concepto,
                moneda: Moneda::Ars,
                renglones: array_map(
                    fn (array $r): RenglonPedido => $r[0] === 'debe'
                        ? RenglonPedido::debe($this->cuenta($r[1]), $r[2])
                        : RenglonPedido::haber($this->cuenta($r[1]), $r[2]),
                    $renglones,
                ),
            );
        }
    }

    /**
     * El balance con el que arranca el ejercicio, como vendría del sistema
     * anterior. Entra por la acción de apertura, así que si no cuadrara este
     * seeder fallaría.
     */
    private function cargarLaApertura(Ejercicio $ejercicio): void
    {
        $saldos = [];

        foreach ([
            ['1.1.01.010', '18400000.00', true],
            ['1.1.02.001', '6250000.00', true],
            ['1.1.04.001', '31000000.00', true],
            ['1.1.04.002', '4100000.00', true],
            ['1.2.01.003', '2600000.00', true],
            ['1.2.01.004', '1900000.00', true],
            ['1.2.01.090', '1350000.00', false],
            ['2.1.01.001', '7300000.00', false],
            ['2.1.01.002', '9800000.00', false],
            ['2.1.02.002', '1450000.00', false],
            ['2.1.03.001', '3100000.00', false],
            ['2.1.05.002', '950000.00', false],
            ['3.1.01.001', '30000000.00', false],
            ['3.2.01.001', '10300000.00', false],
        ] as [$codigo, $importe, $alDebe]) {
            $monto = Monto::de($importe, Moneda::Ars);
            $cuenta = $this->cuenta($codigo);

            $saldos[] = $alDebe
                ? SaldoDeApertura::deudor($cuenta, $monto)
                : SaldoDeApertura::acreedor($cuenta, $monto);
        }

        app(CargarSaldosDeApertura::class)->handle($ejercicio, $saldos);
    }

    /**
     * @return list<array{0: CarbonImmutable, 1: string, 2: list<array{0: string, 1: string, 2: string}>}>
     */
    private function movimientos(): array
    {
        return [
            [
                CarbonImmutable::create(2026, 1, 2),
                'Aporte de capital inicial',
                [
                    ['debe', '1.1.01.010', '50000000.00'],
                    ['haber', '3.1.01.001', '50000000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 2, 10),
                'Compra de 4 robots GS140 al exterior',
                [
                    ['debe', '1.1.04.001', '32000000.00'],
                    ['debe', '1.1.03.001', '6720000.00'],
                    ['haber', '2.1.01.002', '38720000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 3, 5),
                'Venta de 1 robot GS140 con instalación — Factura A 0001-00000001',
                [
                    ['debe', '1.1.02.001', '14520000.00'],
                    ['haber', '4.1.01.001', '11000000.00'],
                    ['haber', '4.1.03.002', '1000000.00'],
                    ['haber', '2.1.02.001', '2520000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 3, 5),
                'Costo del robot vendido',
                [
                    ['debe', '5.1.01.001', '8000000.00'],
                    ['haber', '1.1.04.001', '8000000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 3, 5),
                'Provisión para garantía del equipo vendido (12 meses)',
                [
                    ['debe', '5.2.05.001', '330000.00'],
                    ['haber', '2.1.05.002', '330000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 3, 20),
                'Cobro de la factura A 0001-00000001 con retenciones',
                [
                    ['debe', '1.1.01.010', '14011800.00'],
                    ['debe', '1.1.03.004', '217800.00'],
                    ['debe', '1.1.03.002', '290400.00'],
                    ['haber', '1.1.02.001', '14520000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 3, 31),
                'Sueldos y cargas sociales de marzo',
                [
                    ['debe', '5.3.01.001', '4200000.00'],
                    ['debe', '5.3.01.002', '1050000.00'],
                    ['haber', '2.1.03.001', '3486000.00'],
                    ['haber', '2.1.03.002', '1764000.00'],
                ],
            ],
            [
                CarbonImmutable::create(2026, 4, 2),
                'Servicio técnico fuera de garantía — Factura B 0001-00000007',
                [
                    ['debe', '1.1.02.001', '423500.00'],
                    ['haber', '4.1.03.001', '350000.00'],
                    ['haber', '2.1.02.001', '73500.00'],
                ],
            ],
        ];
    }

    private function cuenta(string $codigo): PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->sole();
    }
}
