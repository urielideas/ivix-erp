<?php

namespace App\Dominio\Compras\Acciones;

use App\Dominio\Compras\Excepciones\CompraInvalida;
use App\Dominio\Compras\Percepcion;
use App\Dominio\Compras\RenglonComprado;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Compras\FacturaCompra;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Registra una factura de proveedor.
 *
 * La diferencia de fondo con las ventas: el número no lo pone IVIX, lo pone
 * el proveedor. Así que acá el control no es numerar bien, es no cargar dos
 * veces la misma factura.
 */
class RegistrarFacturaDeCompra
{
    /** Lo que se le debe a un proveedor del país. */
    private const CUENTA_PROVEEDORES = '2.1.01.001';

    /**
     * Lo que se le debe a uno del exterior.
     *
     * Va aparte porque esa deuda está en otra moneda: la mueve el tipo de
     * cambio y se informa por separado. Mezclarla con la local esconde la
     * exposición.
     */
    private const CUENTA_PROVEEDORES_EXTERIOR = '2.1.01.002';

    /** El IVA que IVIX pagó y descuenta del que debe. */
    private const CUENTA_IVA_CREDITO = '1.1.03.001';

    public function __construct(
        private readonly RegistrarAsiento $registrarAsiento,
    ) {}

    /**
     * @param  list<RenglonComprado>  $renglones
     * @param  list<Percepcion>  $percepciones
     */
    public function handle(
        TipoComprobante $tipo,
        Tercero $proveedor,
        LetraComprobante $letra,
        string $puntoVenta,
        int $numero,
        CarbonImmutable $fecha,
        array $renglones,
        array $percepciones = [],
        Moneda $moneda = Moneda::Ars,
        ?CarbonImmutable $venceEl = null,
        ?string $cae = null,
        ?int $registradoPor = null,
        ?string $observaciones = null,
    ): FacturaCompra {
        $this->validar($tipo, $proveedor, $letra, $puntoVenta, $numero, $fecha, $renglones);

        [$neto, $ivaPorAlicuota] = $this->calcular($renglones, $moneda);

        $iva = Monto::cero($moneda);

        foreach ($ivaPorAlicuota as $importe) {
            $iva = $iva->mas($importe);
        }

        $totalPercepciones = Monto::cero($moneda);

        foreach ($percepciones as $percepcion) {
            $totalPercepciones = $totalPercepciones->mas($percepcion->importe);
        }

        // Lo que se le debe al proveedor es lo que dice el papel,
        // percepciones incluidas. Si no sumaran, el asiento diría una cosa y
        // el pago otra.
        $total = $neto->mas($iva)->mas($totalPercepciones);

        return DB::transaction(function () use (
            $tipo, $proveedor, $letra, $puntoVenta, $numero, $fecha, $renglones,
            $percepciones, $moneda, $venceEl, $cae, $registradoPor, $observaciones,
            $neto, $iva, $totalPercepciones, $total
        ): FacturaCompra {
            $factura = FacturaCompra::query()->create([
                'tipo' => $tipo,
                'letra' => $letra,
                'punto_venta' => $puntoVenta,
                'numero' => $numero,
                'tercero_id' => $proveedor->id,
                'fecha' => $fecha,
                'vence_el' => $venceEl,
                'moneda' => $moneda->value,
                'neto' => $neto->centavos(),
                'iva' => $iva->centavos(),
                'percepciones' => $totalPercepciones->centavos(),
                'total' => $total->centavos(),
                'cae' => $cae,
                'registrado_por' => $registradoPor,
                'observaciones' => $observaciones,
            ]);

            foreach ($renglones as $orden => $renglon) {
                $factura->renglones()->create([
                    'orden' => $orden + 1,
                    'producto_id' => $renglon->producto?->id,
                    'cuenta_id' => $renglon->cuentaImputable()?->id,
                    'detalle' => $renglon->comoSeLlama(),
                    'cantidad' => $renglon->cantidad,
                    'precio_unitario' => $renglon->precioUnitario->centavos(),
                    'descuento_porciento' => $renglon->descuentoPorciento,
                    'alicuota' => $renglon->alicuota->value,
                    'neto' => $renglon->neto()->centavos(),
                ]);
            }

            foreach ($percepciones as $percepcion) {
                $factura->percepcionesCobradas()->create([
                    'tipo' => $percepcion->tipo,
                    'importe' => $percepcion->importe->centavos(),
                ]);
            }

            $factura->asiento_id = $this->asientoDe(
                $factura, $proveedor, $renglones, $percepciones,
                $iva, $total, $fecha, $moneda, $registradoPor,
            )->id;
            $factura->save();

            return $factura->refresh();
        });
    }

    /**
     * @param  list<RenglonComprado>  $renglones
     */
    private function validar(
        TipoComprobante $tipo,
        Tercero $proveedor,
        LetraComprobante $letra,
        string $puntoVenta,
        int $numero,
        CarbonImmutable $fecha,
        array $renglones,
    ): void {
        if ($renglones === []) {
            throw CompraInvalida::sinRenglones();
        }

        if ($numero < 1) {
            throw CompraInvalida::numeroInvalido($numero);
        }

        // Una factura con fecha futura no existe todavía; casi siempre es un
        // año mal tipeado.
        if ($fecha->isAfter(CarbonImmutable::today())) {
            throw CompraInvalida::fechaFutura($fecha);
        }

        $yaCargada = FacturaCompra::query()
            ->where('tercero_id', $proveedor->id)
            ->where('tipo', $tipo->value)
            ->where('letra', $letra->value)
            ->where('punto_venta', $puntoVenta)
            ->where('numero', $numero)
            ->first();

        if ($yaCargada !== null) {
            throw CompraInvalida::yaCargada($yaCargada);
        }

        foreach ($renglones as $renglon) {
            if (bccomp($renglon->cantidad, '0', 6) !== 1) {
                throw CompraInvalida::cantidadInvalida($renglon->cantidad);
            }

            if ($renglon->cuentaImputable() === null) {
                throw CompraInvalida::renglonSinCuenta(
                    $renglon->producto?->codigo ?? $renglon->comoSeLlama(),
                );
            }
        }
    }

    /**
     * El neto total y el IVA de cada alícuota.
     *
     * Igual que en las ventas: el IVA sale del neto acumulado de cada
     * alícuota, no de cada renglón por separado.
     *
     * @param  list<RenglonComprado>  $renglones
     * @return array{Monto, array<int, Monto>}
     */
    private function calcular(array $renglones, Moneda $moneda): array
    {
        $netoPorAlicuota = [];
        $neto = Monto::cero($moneda);

        foreach ($renglones as $renglon) {
            $codigo = $renglon->alicuota->value;

            $netoPorAlicuota[$codigo] = isset($netoPorAlicuota[$codigo])
                ? $netoPorAlicuota[$codigo]->mas($renglon->neto())
                : $renglon->neto();

            $neto = $neto->mas($renglon->neto());
        }

        $ivaPorAlicuota = [];

        foreach ($netoPorAlicuota as $codigo => $netoDeLaAlicuota) {
            $ivaPorAlicuota[$codigo] = $netoDeLaAlicuota->por(
                AlicuotaIva::from($codigo)->factor(),
                Redondeo::AlPar,
            );
        }

        return [$neto, $ivaPorAlicuota];
    }

    /**
     * El asiento: al debe lo que se compró y los impuestos a favor, al haber
     * el total que se le debe al proveedor.
     *
     * @param  list<RenglonComprado>  $renglones
     * @param  list<Percepcion>  $percepciones
     */
    private function asientoDe(
        FacturaCompra $factura,
        Tercero $proveedor,
        array $renglones,
        array $percepciones,
        Monto $iva,
        Monto $total,
        CarbonImmutable $fecha,
        Moneda $moneda,
        ?int $registradoPor,
    ): Asiento {
        $ejercicio = Ejercicio::query()
            ->where('estado', 'abierto')
            ->orderBy('numero')
            ->first();

        if ($ejercicio === null) {
            throw CompraInvalida::sinEjercicioAbierto();
        }

        $pedidos = [];

        // Lo comprado, agrupado por cuenta: un asiento con un renglón por
        // cada ítem de una factura de cien líneas no se lee.
        foreach ($this->netoPorCuenta($renglones) as $cuentaId => $importe) {
            $pedidos[] = RenglonPedido::debeDe(
                PlanCuenta::query()->findOrFail($cuentaId),
                $importe,
            );
        }

        if (! $iva->esCero()) {
            $pedidos[] = RenglonPedido::debeDe(
                $this->cuenta(self::CUENTA_IVA_CREDITO)
                    ?? throw CompraInvalida::faltaLaCuenta(self::CUENTA_IVA_CREDITO, 'IVA crédito fiscal'),
                $iva,
            );
        }

        // Las percepciones no son un gasto: son pagos a cuenta de impuestos
        // propios, así que van al activo.
        foreach ($this->percepcionesPorCuenta($percepciones, $moneda) as $codigo => $importe) {
            $pedidos[] = RenglonPedido::debeDe(
                $this->cuenta($codigo)
                    ?? throw CompraInvalida::faltaLaCuenta($codigo, 'percepciones sufridas'),
                $importe,
            );
        }

        $codigoDeuda = $proveedor->condicion_iva->esDelExterior()
            ? self::CUENTA_PROVEEDORES_EXTERIOR
            : self::CUENTA_PROVEEDORES;

        $pedidos[] = RenglonPedido::haberDe(
            $this->cuenta($codigoDeuda)
                ?? throw CompraInvalida::faltaLaCuenta($codigoDeuda, 'la deuda con el proveedor'),
            $total,
            $proveedor->razon_social,
        );

        return $this->registrarAsiento->handle(
            ejercicio: $ejercicio,
            fecha: $fecha,
            concepto: $factura->escrito().' — '.$proveedor->razon_social,
            moneda: $moneda,
            renglones: $pedidos,
            origen: $factura,
            registradoPor: $registradoPor,
        );
    }

    /**
     * @param  list<RenglonComprado>  $renglones
     * @return array<int, Monto>
     */
    private function netoPorCuenta(array $renglones): array
    {
        $porCuenta = [];

        foreach ($renglones as $renglon) {
            $id = (int) $renglon->cuentaImputable()->id;

            $porCuenta[$id] = isset($porCuenta[$id])
                ? $porCuenta[$id]->mas($renglon->neto())
                : $renglon->neto();
        }

        return $porCuenta;
    }

    /**
     * @param  list<Percepcion>  $percepciones
     * @return array<string, Monto>
     */
    private function percepcionesPorCuenta(array $percepciones, Moneda $moneda): array
    {
        $porCuenta = [];

        foreach ($percepciones as $percepcion) {
            $codigo = $percepcion->tipo->cuenta();

            $porCuenta[$codigo] = isset($porCuenta[$codigo])
                ? $porCuenta[$codigo]->mas($percepcion->importe)
                : $percepcion->importe;
        }

        return $porCuenta;
    }

    private function cuenta(string $codigo): ?PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->first();
    }
}
