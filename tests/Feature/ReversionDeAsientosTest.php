<?php

namespace Tests\Feature;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\Acciones\RevertirAsiento;
use App\Dominio\Contabilidad\Excepciones\ReversionInvalida;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanDeCuentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La reversión de un asiento registrado.
 *
 * Es la única forma de corregir contabilidad ya registrada: el libro es
 * append-only, así que un error no se borra, se contra-asienta. Lo que pasó
 * queda, y al lado queda su corrección.
 */
class ReversionDeAsientosTest extends TestCase
{
    use RefreshDatabase;

    private Ejercicio $ejercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanDeCuentasSeeder::class);
        $this->ejercicio = Ejercicio::factory()->abierto()->delAnio(2026)->create();
    }

    public function test_la_reversion_da_vuelta_el_debe_y_el_haber(): void
    {
        $original = $this->asiento();

        $reversion = $this->revertir($original);

        $porCuenta = $reversion->renglones
            ->mapWithKeys(fn ($r): array => [$r->cuenta->codigo => [$r->debe, $r->haber]]);

        // El original: 1.1.01.001 al debe, 4.1.01.001 al haber.
        $this->assertSame([0, 10000000], $porCuenta['1.1.01.001'], 'Lo que estaba al debe va al haber.');
        $this->assertSame([10000000, 0], $porCuenta['4.1.01.001'], 'Y al revés.');
    }

    public function test_la_reversion_tambien_cuadra(): void
    {
        $reversion = $this->revertir($this->asiento());

        $this->assertSame(
            $reversion->totalDebe()->centavos(),
            $reversion->totalHaber()->centavos(),
        );
    }

    /**
     * Los dos quedan apuntándose. Si el vínculo fuera de un solo lado, desde
     * el asiento original no se vería que ya fue corregido, y alguien lo
     * revertiría otra vez.
     */
    public function test_los_dos_asientos_quedan_vinculados(): void
    {
        $original = $this->asiento();

        $reversion = $this->revertir($original);

        $this->assertSame($original->id, $reversion->revierte_a_id);
        $this->assertSame($reversion->id, $original->fresh()->revertido_por_id);
    }

    public function test_el_concepto_dice_a_que_asiento_revierte(): void
    {
        $original = $this->asiento();

        $reversion = $this->revertir($original);

        $this->assertStringContainsString('Reversión', $reversion->concepto);
        $this->assertStringContainsString((string) $original->numero, $reversion->concepto);
    }

    public function test_un_asiento_no_se_puede_revertir_dos_veces(): void
    {
        $original = $this->asiento();
        $this->revertir($original);

        $this->expectException(ReversionInvalida::class);
        $this->expectExceptionMessageMatches('/ya fue revertido/');

        $this->revertir($original->fresh());
    }

    /**
     * Revertir una reversión es volver a aplicar el original por la ventana.
     * Si hace falta el efecto otra vez, se registra un asiento nuevo que
     * diga por qué.
     */
    public function test_una_reversion_no_se_revierte(): void
    {
        $reversion = $this->revertir($this->asiento());

        $this->expectException(ReversionInvalida::class);
        $this->expectExceptionMessageMatches('/ya es una reversión/');

        $this->revertir($reversion);
    }

    public function test_un_asiento_en_borrador_no_se_revierte(): void
    {
        $borrador = Asiento::query()->create([
            'ejercicio_id' => $this->ejercicio->id,
            'numero' => 99,
            'fecha' => '2026-05-10',
            'concepto' => 'Sin registrar',
            'moneda' => Moneda::Ars->value,
        ]);

        $this->expectException(ReversionInvalida::class);
        $this->expectExceptionMessageMatches('/no está registrado/');

        $this->revertir($borrador);
    }

    /**
     * La reversión lleva su propia fecha: un error de mayo que se descubre
     * en agosto se corrige en agosto. Fecharla en mayo sería reescribir un
     * mes ya cerrado.
     */
    public function test_la_reversion_lleva_su_propia_fecha(): void
    {
        $original = $this->asiento();

        $reversion = $this->revertir($original, CarbonImmutable::parse('2026-08-20'));

        $this->assertSame('2026-08-20', $reversion->fecha->toDateString());
        $this->assertSame('2026-05-10', $original->fresh()->fecha->toDateString());
    }

    public function test_la_reversion_queda_registrada_y_con_su_numero(): void
    {
        $original = $this->asiento();

        $reversion = $this->revertir($original);

        $this->assertTrue($reversion->estaRegistrado());
        $this->assertSame($original->numero + 1, $reversion->numero);
    }

    /**
     * Si algo falla, no queda media reversión: ni el asiento nuevo, ni la
     * marca en el original.
     */
    public function test_si_falla_no_queda_nada(): void
    {
        $original = $this->asiento();

        try {
            $this->revertir($original, CarbonImmutable::parse('2030-01-01'));
        } catch (\Throwable) {
            // Fuera del ejercicio: es el fallo que se está probando.
        }

        $this->assertNull($original->fresh()->revertido_por_id);
        $this->assertSame(1, Asiento::query()->count());
    }

    private function asiento(): Asiento
    {
        return app(RegistrarAsiento::class)->handle(
            ejercicio: $this->ejercicio,
            fecha: CarbonImmutable::parse('2026-05-10'),
            concepto: 'Venta de contado',
            moneda: Moneda::Ars,
            renglones: [
                RenglonPedido::debeDe($this->cuenta('1.1.01.001'), Monto::de('100000.00', Moneda::Ars)),
                RenglonPedido::haberDe($this->cuenta('4.1.01.001'), Monto::de('100000.00', Moneda::Ars)),
            ],
        );
    }

    private function revertir(Asiento $asiento, ?CarbonImmutable $fecha = null): Asiento
    {
        return app(RevertirAsiento::class)->handle(
            $asiento,
            $fecha ?? CarbonImmutable::parse('2026-06-01'),
        );
    }

    private function cuenta(string $codigo): PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->firstOrFail();
    }
}
