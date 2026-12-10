<?php

namespace Database\Seeders;

use App\Dominio\Comun\Moneda;
use App\Dominio\Tesoreria\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Tesoreria\CuentaTesoreria;
use Illuminate\Database\Seeder;

/**
 * Las cajas y cuentas bancarias con las que arranca.
 *
 * No son de demostración: sin al menos una cuenta con imputación contable
 * no se puede registrar ningún cobro.
 */
class TesoreriaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->cuenta('CAJA', 'Caja en pesos', TipoCuenta::Caja, '1.1.01.001');
        $this->cuenta('CAJA-USD', 'Caja en dólares', TipoCuenta::Caja, '1.1.01.002', Moneda::Usd);
        $this->cuenta('BCO-ARS', 'Banco cuenta corriente en pesos', TipoCuenta::Banco, '1.1.01.010');
        $this->cuenta('VALORES', 'Valores a depositar', TipoCuenta::Caja, '1.1.01.003');
    }

    private function cuenta(
        string $codigo,
        string $nombre,
        TipoCuenta $tipo,
        string $cuentaContable,
        Moneda $moneda = Moneda::Ars,
    ): void {
        CuentaTesoreria::query()->firstOrCreate(
            ['codigo' => $codigo],
            [
                'nombre' => $nombre,
                'tipo' => $tipo,
                'moneda' => $moneda,
                'cuenta_contable_id' => PlanCuenta::query()
                    ->where('codigo', $cuentaContable)
                    ->value('id'),
                'activa' => true,
            ],
        );
    }
}
