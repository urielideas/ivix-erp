<?php

namespace App\Dominio\Tesoreria\Acciones;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Tesoreria\Excepciones\CobroInvalido;
use App\Dominio\Tesoreria\Imputacion;
use App\Dominio\Tesoreria\PagoRecibido;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\Cobro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Registra un cobro.
 *
 * La plata que entra y la deuda que baja son la misma operación: por
 * separado habría cobros sin imputar y facturas pagas que siguen figurando
 * impagas.
 */
class RegistrarCobro
{
    /** La cuenta donde está lo que el cliente debe. */
    private const CUENTA_CLIENTES = '1.1.02.001';

    /** Lo que el cliente pagó y todavía no se le facturó. */
    private const CUENTA_ANTICIPOS = '2.1.05.001';

    public function __construct(
        private readonly RegistrarAsiento $registrarAsiento,
    ) {}

    /**
     * @param  list<PagoRecibido>  $pagos
     * @param  list<Imputacion>  $imputaciones
     */
    public function handle(
        Tercero $cliente,
        CarbonImmutable $fecha,
        array $pagos,
        array $imputaciones = [],
        ?PuntoVenta $puntoVenta = null,
        Moneda $moneda = Moneda::Ars,
        ?int $registradoPor = null,
        ?string $observaciones = null,
    ): Cobro {
        $recibido = $this->validar($cliente, $pagos, $imputaciones, $moneda);
        $imputado = $this->sumaImputada($imputaciones, $moneda);

        $puntoVenta ??= PuntoVenta::query()->where('activo', true)->first();

        return DB::transaction(function () use (
            $cliente, $fecha, $pagos, $imputaciones, $puntoVenta, $moneda,
            $registradoPor, $observaciones, $recibido, $imputado
        ): Cobro {
            $cobro = Cobro::query()->create([
                'punto_venta_id' => $puntoVenta?->id,
                'numero' => $this->proximoNumero($puntoVenta),
                'tercero_id' => $cliente->id,
                'fecha' => $fecha,
                'moneda' => $moneda->value,
                'recibido' => $recibido->centavos(),
                'imputado' => $imputado->centavos(),
                'registrado_por' => $registradoPor,
                'observaciones' => $observaciones,
            ]);

            foreach ($pagos as $pago) {
                $cobro->pagos()->create([
                    'cuenta_tesoreria_id' => $pago->cuenta->id,
                    'medio' => $pago->medio,
                    'importe' => $pago->importe->centavos(),
                    'referencia' => $pago->referencia,
                    'acreditacion' => $pago->acreditacion,
                ]);
            }

            foreach ($imputaciones as $imputacion) {
                $cobro->imputaciones()->create([
                    'comprobante_id' => $imputacion->comprobante->id,
                    'importe' => $imputacion->importe->centavos(),
                ]);
            }

            $cobro->asiento_id = $this->asientoDe(
                $cobro, $cliente, $pagos, $recibido, $imputado, $fecha, $moneda, $registradoPor,
            )->id;
            $cobro->save();

            return $cobro->refresh();
        });
    }

    /**
     * @param  list<PagoRecibido>  $pagos
     * @param  list<Imputacion>  $imputaciones
     */
    private function validar(
        Tercero $cliente,
        array $pagos,
        array $imputaciones,
        Moneda $moneda,
    ): Monto {
        if ($pagos === []) {
            throw CobroInvalido::sinPagos();
        }

        $recibido = Monto::cero($moneda);

        foreach ($pagos as $pago) {
            if (! $pago->importe->esPositivo()) {
                throw CobroInvalido::pagoNoPositivo($pago->importe);
            }

            if ($pago->cuenta->cuenta_contable_id === null) {
                throw CobroInvalido::cuentaSinImputacionContable($pago->cuenta->escrito());
            }

            $recibido = $recibido->mas($pago->importe);
        }

        // Lo que se aplica a cada comprobante se acumula: dos imputaciones
        // al mismo comprobante que por separado entran pero juntas no, no
        // pueden pasar.
        $porComprobante = [];

        foreach ($imputaciones as $imputacion) {
            $comprobante = $imputacion->comprobante;

            if ($comprobante->tercero_id !== $cliente->id) {
                throw CobroInvalido::deOtroCliente($comprobante);
            }

            if ($comprobante->estaCancelado()) {
                throw CobroInvalido::yaCancelado($comprobante);
            }

            $acumulado = ($porComprobante[$comprobante->id] ?? Monto::cero($moneda))
                ->mas($imputacion->importe);

            if ($acumulado->centavos() > $comprobante->saldo()->centavos()) {
                throw CobroInvalido::masDeLoQueSeDebe($comprobante, $acumulado);
            }

            $porComprobante[$comprobante->id] = $acumulado;
        }

        $imputado = $this->sumaImputada($imputaciones, $moneda);

        if ($imputado->centavos() > $recibido->centavos()) {
            throw CobroInvalido::imputaMasDeLoQueEntro($imputado, $recibido);
        }

        return $recibido;
    }

    /**
     * @param  list<Imputacion>  $imputaciones
     */
    private function sumaImputada(array $imputaciones, Moneda $moneda): Monto
    {
        $suma = Monto::cero($moneda);

        foreach ($imputaciones as $imputacion) {
            $suma = $suma->mas($imputacion->importe);
        }

        return $suma;
    }

    /**
     * El asiento: entra plata a cada cuenta de tesorería, baja lo que el
     * cliente debe, y lo que sobra queda como anticipo.
     *
     * El sobrante no es un ingreso: es plata del cliente que todavía no se
     * le facturó, así que es una deuda de IVIX.
     *
     * @param  list<PagoRecibido>  $pagos
     */
    private function asientoDe(
        Cobro $cobro,
        Tercero $cliente,
        array $pagos,
        Monto $recibido,
        Monto $imputado,
        CarbonImmutable $fecha,
        Moneda $moneda,
        ?int $registradoPor,
    ): Asiento {
        $ejercicio = Ejercicio::query()
            ->where('estado', 'abierto')
            ->orderBy('numero')
            ->first();

        if ($ejercicio === null) {
            throw CobroInvalido::sinEjercicioAbierto();
        }

        $pedidos = [];

        // Lo que entra, agrupado por cuenta contable: dos cheques a la misma
        // cuenta son un solo renglón.
        foreach ($this->entradasPorCuenta($pagos, $moneda) as $cuentaId => $importe) {
            $pedidos[] = RenglonPedido::debeDe(
                PlanCuenta::query()->findOrFail($cuentaId),
                $importe,
                $cobro->escrito(),
            );
        }

        if (! $imputado->esCero()) {
            $pedidos[] = RenglonPedido::haberDe(
                $this->cuenta(self::CUENTA_CLIENTES)
                    ?? throw CobroInvalido::faltaLaCuenta(self::CUENTA_CLIENTES, 'Deudores por ventas'),
                $imputado,
                $cliente->razon_social,
            );
        }

        $anticipo = $recibido->menos($imputado);

        if (! $anticipo->esCero()) {
            $pedidos[] = RenglonPedido::haberDe(
                $this->cuenta(self::CUENTA_ANTICIPOS)
                    ?? throw CobroInvalido::faltaLaCuenta(self::CUENTA_ANTICIPOS, 'Anticipos de clientes'),
                $anticipo,
                $cliente->razon_social,
            );
        }

        return $this->registrarAsiento->handle(
            ejercicio: $ejercicio,
            fecha: $fecha,
            concepto: $cobro->escrito().' — '.$cliente->razon_social,
            moneda: $moneda,
            renglones: $pedidos,
            origen: $cobro,
            registradoPor: $registradoPor,
        );
    }

    /**
     * @param  list<PagoRecibido>  $pagos
     * @return array<int, Monto>
     */
    private function entradasPorCuenta(array $pagos, Moneda $moneda): array
    {
        $porCuenta = [];

        foreach ($pagos as $pago) {
            $id = (int) $pago->cuenta->cuenta_contable_id;

            $porCuenta[$id] = isset($porCuenta[$id])
                ? $porCuenta[$id]->mas($pago->importe)
                : $pago->importe;
        }

        return $porCuenta;
    }

    private function cuenta(string $codigo): ?PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->first();
    }

    private function proximoNumero(?PuntoVenta $puntoVenta): int
    {
        return 1 + (int) Cobro::query()
            ->where('punto_venta_id', $puntoVenta?->id)
            ->lockForUpdate()
            ->max('numero');
    }
}
