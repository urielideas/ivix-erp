<?php

namespace App\Dominio\Tesoreria\Acciones;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Tesoreria\Excepciones\PagoInvalido;
use App\Dominio\Tesoreria\ImputacionDeCompra;
use App\Dominio\Tesoreria\PagoEntregado;
use App\Dominio\Tesoreria\Retencion;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\Pago;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Registra un pago a un proveedor.
 *
 * No es el espejo del cobro. Al pagar, IVIX actúa como agente de
 * retención: lo que el proveedor cancela y lo que se lleva son dos números
 * distintos, y la diferencia es plata que hay que depositarle a ARCA.
 */
class RegistrarPago
{
    private const CUENTA_PROVEEDORES = '2.1.01.001';

    private const CUENTA_PROVEEDORES_EXTERIOR = '2.1.01.002';

    /** Lo que se le pagó al proveedor y todavía no facturó. */
    private const CUENTA_ANTICIPOS = '1.1.03.010';

    public function __construct(
        private readonly RegistrarAsiento $registrarAsiento,
    ) {}

    /**
     * @param  list<PagoEntregado>  $pagos
     * @param  list<ImputacionDeCompra>  $imputaciones
     * @param  list<Retencion>  $retenciones
     */
    public function handle(
        Tercero $proveedor,
        CarbonImmutable $fecha,
        array $pagos,
        array $imputaciones = [],
        array $retenciones = [],
        Moneda $moneda = Moneda::Ars,
        ?int $registradoPor = null,
        ?string $observaciones = null,
    ): Pago {
        [$entregado, $retenido] = $this->validar($proveedor, $pagos, $imputaciones, $retenciones, $moneda);
        $imputado = $this->sumaImputada($imputaciones, $moneda);

        return DB::transaction(function () use (
            $proveedor, $fecha, $pagos, $imputaciones, $retenciones, $moneda,
            $registradoPor, $observaciones, $entregado, $retenido, $imputado
        ): Pago {
            $pago = Pago::query()->create([
                'numero' => $this->proximoNumero(),
                'tercero_id' => $proveedor->id,
                'fecha' => $fecha,
                'moneda' => $moneda->value,
                'entregado' => $entregado->centavos(),
                'retenido' => $retenido->centavos(),
                'imputado' => $imputado->centavos(),
                'registrado_por' => $registradoPor,
                'observaciones' => $observaciones,
            ]);

            foreach ($pagos as $salida) {
                $pago->salidas()->create([
                    'cuenta_tesoreria_id' => $salida->cuenta->id,
                    'medio' => $salida->medio,
                    'importe' => $salida->importe->centavos(),
                    'referencia' => $salida->referencia,
                    'acreditacion' => $salida->acreditacion,
                ]);
            }

            foreach ($imputaciones as $imputacion) {
                $pago->imputaciones()->create([
                    'factura_compra_id' => $imputacion->factura->id,
                    'importe' => $imputacion->importe->centavos(),
                ]);
            }

            foreach ($retenciones as $retencion) {
                $pago->retenciones()->create([
                    'tipo' => $retencion->tipo,
                    'importe' => $retencion->importe->centavos(),
                    'certificado' => $retencion->certificado,
                ]);
            }

            $pago->asiento_id = $this->asientoDe(
                $pago, $proveedor, $pagos, $retenciones,
                $entregado, $retenido, $imputado, $fecha, $moneda, $registradoPor,
            )->id;
            $pago->save();

            return $pago->refresh();
        });
    }

    /**
     * @param  list<PagoEntregado>  $pagos
     * @param  list<ImputacionDeCompra>  $imputaciones
     * @param  list<Retencion>  $retenciones
     * @return array{Monto, Monto}
     */
    private function validar(
        Tercero $proveedor,
        array $pagos,
        array $imputaciones,
        array $retenciones,
        Moneda $moneda,
    ): array {
        if ($pagos === []) {
            throw PagoInvalido::sinSalidas();
        }

        $entregado = Monto::cero($moneda);

        foreach ($pagos as $salida) {
            if (! $salida->importe->esPositivo()) {
                throw PagoInvalido::salidaNoPositiva($salida->importe);
            }

            if ($salida->cuenta->cuenta_contable_id === null) {
                throw PagoInvalido::cuentaSinImputacionContable($salida->cuenta->escrito());
            }

            $entregado = $entregado->mas($salida->importe);
        }

        $retenido = Monto::cero($moneda);

        foreach ($retenciones as $retencion) {
            if (! $retencion->importe->esPositivo()) {
                throw PagoInvalido::retencionNoPositiva($retencion->importe);
            }

            $retenido = $retenido->mas($retencion->importe);
        }

        // Dos imputaciones a la misma factura que por separado entran pero
        // juntas no, no pueden pasar.
        $porFactura = [];

        foreach ($imputaciones as $imputacion) {
            $factura = $imputacion->factura;

            if ($factura->tercero_id !== $proveedor->id) {
                throw PagoInvalido::deOtroProveedor($factura);
            }

            if ($factura->estaCancelada()) {
                throw PagoInvalido::yaCancelada($factura);
            }

            $acumulado = ($porFactura[$factura->id] ?? Monto::cero($moneda))
                ->mas($imputacion->importe);

            if ($acumulado->centavos() > $factura->saldo()->centavos()) {
                throw PagoInvalido::masDeLoQueSeDebe($factura, $acumulado);
            }

            $porFactura[$factura->id] = $acumulado;
        }

        $imputado = $this->sumaImputada($imputaciones, $moneda);

        // La retención cancela deuda igual que la plata: es un pago hecho en
        // nombre del proveedor. Por eso suma acá.
        $disponible = $entregado->mas($retenido);

        if ($imputado->centavos() > $disponible->centavos()) {
            throw PagoInvalido::cancelaMasDeLoQueSalio($imputado, $disponible);
        }

        return [$entregado, $retenido];
    }

    /**
     * @param  list<ImputacionDeCompra>  $imputaciones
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
     * El asiento: baja la deuda con el proveedor, sale plata de tesorería y
     * queda lo retenido como deuda con el fisco.
     *
     * @param  list<PagoEntregado>  $pagos
     * @param  list<Retencion>  $retenciones
     */
    private function asientoDe(
        Pago $pago,
        Tercero $proveedor,
        array $pagos,
        array $retenciones,
        Monto $entregado,
        Monto $retenido,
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
            throw PagoInvalido::sinEjercicioAbierto();
        }

        $pedidos = [];

        if (! $imputado->esCero()) {
            $codigoDeuda = $proveedor->condicion_iva->esDelExterior()
                ? self::CUENTA_PROVEEDORES_EXTERIOR
                : self::CUENTA_PROVEEDORES;

            $pedidos[] = RenglonPedido::debeDe(
                $this->cuenta($codigoDeuda)
                    ?? throw PagoInvalido::faltaLaCuenta($codigoDeuda, 'la deuda con el proveedor'),
                $imputado,
                $proveedor->razon_social,
            );
        }

        // Lo que se pagó de más no es un gasto: es plata de IVIX que quedó
        // en poder del proveedor.
        $anticipo = $entregado->mas($retenido)->menos($imputado);

        if (! $anticipo->esCero()) {
            $pedidos[] = RenglonPedido::debeDe(
                $this->cuenta(self::CUENTA_ANTICIPOS)
                    ?? throw PagoInvalido::faltaLaCuenta(self::CUENTA_ANTICIPOS, 'Anticipos a proveedores'),
                $anticipo,
                $proveedor->razon_social,
            );
        }

        foreach ($this->salidasPorCuenta($pagos) as $cuentaId => $importe) {
            $pedidos[] = RenglonPedido::haberDe(
                PlanCuenta::query()->findOrFail($cuentaId),
                $importe,
                $pago->escrito(),
            );
        }

        // Lo retenido no es de IVIX: hay que depositarlo.
        foreach ($this->retencionesPorCuenta($retenciones) as $codigo => $importe) {
            $pedidos[] = RenglonPedido::haberDe(
                $this->cuenta($codigo)
                    ?? throw PagoInvalido::faltaLaCuenta($codigo, 'retenciones a depositar'),
                $importe,
                $proveedor->razon_social,
            );
        }

        return $this->registrarAsiento->handle(
            ejercicio: $ejercicio,
            fecha: $fecha,
            concepto: $pago->escrito().' — '.$proveedor->razon_social,
            moneda: $moneda,
            renglones: $pedidos,
            origen: $pago,
            registradoPor: $registradoPor,
        );
    }

    /**
     * @param  list<PagoEntregado>  $pagos
     * @return array<int, Monto>
     */
    private function salidasPorCuenta(array $pagos): array
    {
        $porCuenta = [];

        foreach ($pagos as $salida) {
            $id = (int) $salida->cuenta->cuenta_contable_id;

            $porCuenta[$id] = isset($porCuenta[$id])
                ? $porCuenta[$id]->mas($salida->importe)
                : $salida->importe;
        }

        return $porCuenta;
    }

    /**
     * @param  list<Retencion>  $retenciones
     * @return array<string, Monto>
     */
    private function retencionesPorCuenta(array $retenciones): array
    {
        $porCuenta = [];

        foreach ($retenciones as $retencion) {
            $codigo = $retencion->tipo->cuenta();

            $porCuenta[$codigo] = isset($porCuenta[$codigo])
                ? $porCuenta[$codigo]->mas($retencion->importe)
                : $retencion->importe;
        }

        return $porCuenta;
    }

    private function cuenta(string $codigo): ?PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->first();
    }

    private function proximoNumero(): int
    {
        return 1 + (int) Pago::query()->lockForUpdate()->max('numero');
    }
}
