<?php

namespace Tests\Feature;

use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanDeCuentasTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_cuenta_de_activo_tiene_saldo_en_el_debe(): void
    {
        $caja = PlanCuenta::factory()->de(TipoCuenta::Activo)->create();

        $this->assertTrue($caja->saldoEnDebe());
    }

    public function test_una_cuenta_de_pasivo_tiene_saldo_en_el_haber(): void
    {
        $proveedores = PlanCuenta::factory()->de(TipoCuenta::Pasivo)->create();

        $this->assertFalse($proveedores->saldoEnDebe());
    }

    /**
     * Una regularizadora resta del rubro que corrige, así que su saldo normal
     * está del lado contrario al de su tipo: la amortización acumulada es del
     * activo y sin embargo acumula en el haber.
     */
    public function test_una_regularizadora_del_activo_tiene_saldo_en_el_haber(): void
    {
        $amortizacion = PlanCuenta::factory()
            ->de(TipoCuenta::Activo)
            ->regularizadora()
            ->create();

        $this->assertFalse($amortizacion->saldoEnDebe());
    }

    public function test_una_regularizadora_del_pasivo_tiene_saldo_en_el_debe(): void
    {
        $cuenta = PlanCuenta::factory()
            ->de(TipoCuenta::Pasivo)
            ->regularizadora()
            ->create();

        $this->assertTrue($cuenta->saldoEnDebe());
    }

    public function test_el_plan_argentino_se_carga_completo_y_coherente(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);

        $cuentas = PlanCuenta::query()->get();

        $this->assertGreaterThan(70, $cuentas->count());
        $this->assertSame(
            $cuentas->pluck('codigo')->unique()->count(),
            $cuentas->count(),
            'Hay códigos de cuenta repetidos.',
        );
    }

    public function test_cada_cuenta_del_plan_cuelga_de_una_que_existe(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);

        $cuentas = PlanCuenta::query()->get()->keyBy('id');

        foreach ($cuentas as $cuenta) {
            if ($cuenta->padre_id === null) {
                continue;
            }

            $this->assertArrayHasKey(
                $cuenta->padre_id,
                $cuentas->all(),
                "La cuenta {$cuenta->codigo} cuelga de una cuenta que no existe.",
            );
        }
    }

    /**
     * Si una cuenta tiene hijas no puede recibir imputaciones: su saldo tiene
     * que ser la suma de sus partes y nada más.
     */
    public function test_ninguna_cuenta_con_hijas_es_imputable(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);

        $conHijas = PlanCuenta::query()->has('hijas')->where('imputable', true)->get();

        $this->assertSame(
            [],
            $conHijas->pluck('codigo')->all(),
            'Estas cuentas agrupan y además aceptan imputaciones.',
        );
    }

    public function test_toda_hoja_del_plan_es_imputable(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);

        $hojasNoImputables = PlanCuenta::query()
            ->doesntHave('hijas')
            ->where('imputable', false)
            ->get();

        $this->assertSame([], $hojasNoImputables->pluck('codigo')->all());
    }

    public function test_el_plan_tiene_las_cuentas_que_el_negocio_necesita(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);

        $imprescindibles = [
            '1.1.03.001',  // IVA crédito fiscal
            '1.1.04.001',  // Robots para la venta
            '2.1.02.001',  // IVA débito fiscal
            '2.1.05.002',  // Provisión para garantías
            '4.1.01.001',  // Ventas de equipos
            '5.1.01.001',  // Costo de equipos vendidos
            '5.2.05.001',  // Gastos de garantía
        ];

        foreach ($imprescindibles as $codigo) {
            $this->assertDatabaseHas('plan_cuentas', ['codigo' => $codigo]);
        }
    }

    public function test_el_seeder_se_puede_correr_dos_veces_sin_duplicar(): void
    {
        $this->seed(PlanDeCuentasSeeder::class);
        $primera = PlanCuenta::query()->count();

        $this->seed(PlanDeCuentasSeeder::class);

        $this->assertSame($primera, PlanCuenta::query()->count());
    }
}
