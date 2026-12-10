<?php

namespace App\Dominio\Terceros\Acciones;

use App\Dominio\Terceros\Excepciones\TerceroInvalido;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TerceroPedido;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use Illuminate\Support\Facades\DB;

/**
 * La única puerta de alta de un tercero.
 *
 * Igual que con los asientos: las reglas viven acá y no en el formulario, así
 * valen también cuando el alta viene de la API del sitio o de una importación.
 */
class RegistrarTercero
{
    public function handle(TerceroPedido $pedido): Tercero
    {
        $this->validar($pedido);

        return DB::transaction(function () use ($pedido): Tercero {
            $tercero = Tercero::query()->create([
                'codigo' => $this->proximoCodigo(),
                'razon_social' => trim($pedido->razonSocial),
                'nombre_fantasia' => $pedido->nombreFantasia,
                'tipo_documento' => $pedido->tipoDocumentoEfectivo()->value,
                'numero_documento' => $pedido->numeroDocumento(),
                'condicion_iva' => $pedido->condicionIva,
                'condicion_iibb' => $pedido->condicionIibb,
                'numero_iibb' => $pedido->numeroIibb,
                'es_agente_retencion' => $pedido->esAgenteRetencion,
                'es_agente_percepcion' => $pedido->esAgentePercepcion,
                'notas' => $pedido->notas,
            ]);

            foreach ($pedido->roles as $rol) {
                $tercero->roles()->create([
                    'rol' => $rol,
                    'cuenta_id' => $this->cuentaDe($rol),
                    'limite_credito' => $rol === RolTercero::Cliente
                        ? $pedido->limiteCredito?->centavos()
                        : null,
                    'dias_pago' => $pedido->diasPago,
                ]);
            }

            return $tercero->load('roles');
        });
    }

    private function validar(TerceroPedido $pedido): void
    {
        if (trim($pedido->razonSocial) === '') {
            throw TerceroInvalido::sinRazonSocial();
        }

        if ($pedido->roles === []) {
            throw TerceroInvalido::sinRoles();
        }

        $vistos = [];

        foreach ($pedido->roles as $rol) {
            if (isset($vistos[$rol->value])) {
                throw TerceroInvalido::rolRepetido($rol->etiqueta());
            }

            $vistos[$rol->value] = true;
        }

        if ($pedido->condicionIva->exigeCuit() && $pedido->cuit === null) {
            throw TerceroInvalido::exigeCuit($pedido->condicionIva);
        }

        if ($pedido->condicionIibb?->exigeNumero() === true && $pedido->numeroIibb === null) {
            throw TerceroInvalido::iibbSinNumero();
        }

        if ($pedido->diasPago !== null && $pedido->diasPago < 0) {
            throw TerceroInvalido::diasPago($pedido->diasPago);
        }

        $this->exigirDocumentoLibre($pedido);
    }

    private function exigirDocumentoLibre(TerceroPedido $pedido): void
    {
        $numero = $pedido->numeroDocumento();

        if ($numero === null) {
            return;
        }

        // Vale también para un documento sin tipo reconocido, como el
        // identificador fiscal de un proveedor del exterior: dos fichas con
        // el mismo número son dos cuentas corrientes del mismo tercero,
        // tenga o no ese número un formato que sepamos validar.
        $tipo = $pedido->tipoDocumentoEfectivo();

        $existente = Tercero::query()
            ->where('tipo_documento', $tipo->value)
            ->where('numero_documento', $numero)
            ->first();

        if ($existente !== null) {
            throw TerceroInvalido::documentoRepetido(
                $pedido->cuit?->escrito() ?? $numero,
                $existente->codigo,
            );
        }
    }

    /**
     * El código legible del tercero, correlativo.
     *
     * Se toma del máximo guardado y no de un contador aparte: el alta es poco
     * frecuente y así no hay un segundo número que pueda quedar desfasado.
     */
    private function proximoCodigo(): string
    {
        $ultimo = (int) str_replace(
            'T-',
            '',
            (string) Tercero::query()->lockForUpdate()->max('codigo'),
        );

        return 'T-'.str_pad((string) ($ultimo + 1), 5, '0', STR_PAD_LEFT);
    }

    private function cuentaDe(RolTercero $rol): ?int
    {
        $codigo = $rol->cuentaPorDefecto();

        if ($codigo === null) {
            return null;
        }

        return PlanCuenta::query()->where('codigo', $codigo)->value('id');
    }
}
