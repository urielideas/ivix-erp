<?php

namespace App\Dominio\Ventas\Acciones;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\Acciones\RegistrarAsiento;
use App\Dominio\Contabilidad\RenglonPedido;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Ventas\Excepciones\ComprobanteInvalido;
use App\Dominio\Ventas\RenglonFacturado;
use App\Dominio\Ventas\TipoComprobante;
use App\Dominio\Ventas\Totales;
use App\Models\Contabilidad\Asiento;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Terceros\Tercero;
use App\Models\Ventas\Comprobante;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Emite un comprobante de venta.
 *
 * Es una sola operación: numera, calcula, entrega los equipos y registra el
 * asiento. Si se pudieran hacer por separado habría equipos facturados que
 * siguen figurando disponibles, o ventas sin asiento.
 */
class EmitirComprobante
{
    /** La cuenta donde va lo que el cliente debe. */
    private const CUENTA_CLIENTES = '1.1.02.001';

    /**
     * El IVA que se le cobró al cliente y se le debe a ARCA.
     *
     * 2.1.02 son cargas fiscales. 2.1.05.001, que está al lado en el plan,
     * es «Anticipos de clientes»: imputar ahí deja el asiento cuadrado y la
     * posición de IVA mal, que es el error que no se ve.
     */
    private const CUENTA_IVA_DEBITO = '2.1.02.001';

    public function __construct(
        private readonly RegistrarAsiento $registrarAsiento,
        private readonly MoverSerie $moverSerie,
    ) {}

    /**
     * @param  list<RenglonFacturado>  $renglones
     */
    public function handle(
        TipoComprobante $tipo,
        PuntoVenta $puntoVenta,
        Tercero $cliente,
        array $renglones,
        ?CarbonImmutable $fecha = null,
        Moneda $moneda = Moneda::Ars,
        ?int $emitidoPor = null,
        ?string $observaciones = null,
    ): Comprobante {
        $fecha ??= CarbonImmutable::today();

        $this->validar($renglones);

        $empresa = Empresa::actual();

        // La letra la decide la condición de IVA de las dos partes, nunca
        // quien factura.
        $letra = LetraComprobante::para(
            $empresa?->condicion_iva ?? CondicionIva::ResponsableInscripto,
            $cliente->condicion_iva,
        );

        $totales = Totales::de($renglones, $moneda);

        return DB::transaction(function () use (
            $tipo, $puntoVenta, $cliente, $renglones, $fecha, $moneda,
            $emitidoPor, $observaciones, $letra, $totales, $empresa
        ): Comprobante {
            $comprobante = Comprobante::query()->create([
                'tipo' => $tipo,
                'letra' => $letra,
                'punto_venta_id' => $puntoVenta->id,
                'numero' => $this->proximoNumero($puntoVenta, $tipo, $letra),
                'tercero_id' => $cliente->id,
                'fecha' => $fecha,
                'moneda' => $moneda->value,
                'neto' => $totales->neto()->centavos(),
                'iva' => $totales->iva()->centavos(),
                'total' => $totales->total()->centavos(),
                'estado' => 'emitido',

                // Mientras no haya certificado, lo que se emite es prueba. Un
                // papel que parece una factura y no lo es trae un problema
                // más grande que no tener el papel.
                'es_fiscal' => $empresa?->puedeFacturarEnFirme() ?? false,

                'emitido_por' => $emitidoPor,
                'observaciones' => $observaciones,
            ]);

            foreach ($renglones as $orden => $renglon) {
                $comprobante->renglones()->create([
                    'orden' => $orden + 1,
                    'producto_id' => $renglon->producto?->id,
                    'serie_id' => $renglon->serie?->id,
                    'detalle' => $renglon->detalle
                        ?? $renglon->producto?->nombre
                        ?? 'Sin detalle',
                    'cantidad' => $renglon->cantidad,
                    'precio_unitario' => $renglon->precioUnitario->centavos(),
                    'descuento_porciento' => $renglon->descuentoPorciento,
                    'alicuota' => $renglon->alicuota->value,
                    'neto' => $renglon->neto()->centavos(),
                ]);
            }

            foreach ($totales->porAlicuota() as $codigo => $fila) {
                $comprobante->alicuotas()->create([
                    'alicuota' => $codigo,
                    'neto' => $fila['neto']->centavos(),
                    'iva' => $fila['iva']->centavos(),
                ]);
            }

            $this->entregarLasSeries($comprobante, $renglones, $fecha, $emitidoPor);

            if ($tipo->tieneEfectoContable()) {
                $comprobante->asiento_id = $this->asientoDe(
                    $comprobante, $renglones, $totales, $cliente, $fecha, $moneda, $emitidoPor,
                )->id;
                $comprobante->save();
            }

            return $comprobante->refresh();
        });
    }

    /**
     * @param  list<RenglonFacturado>  $renglones
     */
    private function validar(array $renglones): void
    {
        if ($renglones === []) {
            throw ComprobanteInvalido::sinRenglones();
        }

        foreach ($renglones as $renglon) {
            if (bccomp($renglon->cantidad, '0', 6) !== 1) {
                throw ComprobanteInvalido::cantidadInvalida($renglon->cantidad);
            }

            if ($renglon->precioUnitario->esNegativo()) {
                throw ComprobanteInvalido::precioNegativo();
            }

            if ($renglon->serie !== null && ! $renglon->serie->estado->estaDisponible()) {
                throw ComprobanteInvalido::serieNoDisponible($renglon->serie);
            }
        }
    }

    /**
     * @param  list<RenglonFacturado>  $renglones
     */
    private function entregarLasSeries(
        Comprobante $comprobante,
        array $renglones,
        CarbonImmutable $fecha,
        ?int $emitidoPor,
    ): void {
        foreach ($renglones as $renglon) {
            if ($renglon->serie === null) {
                continue;
            }

            $this->moverSerie->handle(
                serie: $renglon->serie,
                nuevo: EstadoSerie::Entregada,
                motivo: MotivoMovimiento::Entrega,
                tercero: $comprobante->tercero,
                fecha: $fecha,
                origen: $comprobante,
                registradoPor: $emitidoPor,
            );
        }
    }

    /**
     * El asiento de la venta: el total al debe del cliente, el neto al haber
     * de ventas y el IVA al haber de su cuenta.
     *
     * Si el neto fuera al debe del cliente sin el IVA, la cuenta corriente
     * no coincidiría con lo que se le reclama.
     *
     * @param  list<RenglonFacturado>  $renglones
     */
    private function asientoDe(
        Comprobante $comprobante,
        array $renglones,
        Totales $totales,
        Tercero $cliente,
        CarbonImmutable $fecha,
        Moneda $moneda,
        ?int $emitidoPor,
    ): Asiento {
        $ejercicio = Ejercicio::query()
            ->where('estado', 'abierto')
            ->orderBy('numero')
            ->first();

        if ($ejercicio === null) {
            throw ComprobanteInvalido::sinEjercicioAbierto();
        }

        $pedidos = [RenglonPedido::debeDe(
            $this->cuenta(self::CUENTA_CLIENTES)
                ?? throw ComprobanteInvalido::faltaLaCuenta(self::CUENTA_CLIENTES, 'Deudores por ventas'),
            $totales->total(),
            $cliente->razon_social,
        )];

        // Las ventas se agrupan por cuenta: un asiento con un renglón por
        // cada ítem de una factura de cien líneas no se lee.
        foreach ($this->netoPorCuentaDeVenta($renglones) as $codigo => $neto) {
            $pedidos[] = RenglonPedido::haberDe($this->cuenta($codigo), $neto);
        }

        if (! $totales->iva()->esCero()) {
            $pedidos[] = RenglonPedido::haberDe(
                $this->cuenta(self::CUENTA_IVA_DEBITO)
                    ?? throw ComprobanteInvalido::faltaLaCuenta(self::CUENTA_IVA_DEBITO, 'IVA débito fiscal'),
                $totales->iva(),
            );
        }

        return $this->registrarAsiento->handle(
            ejercicio: $ejercicio,
            fecha: $fecha,
            concepto: $comprobante->escrito().' — '.$cliente->razon_social,
            moneda: $moneda,
            renglones: $pedidos,
            origen: $comprobante,
            registradoPor: $emitidoPor,
        );
    }

    /**
     * @param  list<RenglonFacturado>  $renglones
     * @return array<string, Monto>
     */
    private function netoPorCuentaDeVenta(array $renglones): array
    {
        $porCuenta = [];

        foreach ($renglones as $renglon) {
            $cuenta = $renglon->producto?->cuentaVenta;

            if ($cuenta === null) {
                throw ComprobanteInvalido::sinCuentaDeVenta(
                    $renglon->producto?->codigo ?? ($renglon->detalle ?? 'el renglón'),
                );
            }

            $porCuenta[$cuenta->codigo] = isset($porCuenta[$cuenta->codigo])
                ? $porCuenta[$cuenta->codigo]->mas($renglon->neto())
                : $renglon->neto();
        }

        return $porCuenta;
    }

    private function cuenta(string $codigo): ?PlanCuenta
    {
        return PlanCuenta::query()->where('codigo', $codigo)->first();
    }

    /**
     * Correlativo por punto de venta, tipo y letra: son series separadas y
     * ARCA las sigue por separado.
     */
    private function proximoNumero(
        PuntoVenta $puntoVenta,
        TipoComprobante $tipo,
        LetraComprobante $letra,
    ): int {
        $ultimo = (int) Comprobante::query()
            ->where('punto_venta_id', $puntoVenta->id)
            ->where('tipo', $tipo->value)
            ->where('letra', $letra->value)
            ->lockForUpdate()
            ->max('numero');

        return $ultimo + 1;
    }
}
