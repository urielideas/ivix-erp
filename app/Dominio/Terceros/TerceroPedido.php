<?php

namespace App\Dominio\Terceros;

use App\Dominio\Comun\Monto;

/**
 * Lo que hace falta para dar de alta un tercero.
 *
 * Es un pedido, no el tercero: separa lo que pide quien lo da de alta de lo
 * que el sistema decide (el código, las cuentas de cada rol).
 */
final readonly class TerceroPedido
{
    /**
     * @param  list<RolTercero>  $roles
     */
    public function __construct(
        public string $razonSocial,
        public CondicionIva $condicionIva,
        public array $roles,
        public ?Cuit $cuit = null,
        public ?string $documento = null,
        public TipoDocumento $tipoDocumento = TipoDocumento::Dni,
        public ?string $nombreFantasia = null,
        public ?CondicionIibb $condicionIibb = null,
        public ?string $numeroIibb = null,
        public ?Monto $limiteCredito = null,
        public ?int $diasPago = null,
        public bool $esAgenteRetencion = false,
        public bool $esAgentePercepcion = false,
        public ?string $notas = null,
    ) {}

    /**
     * El tipo de documento que corresponde: si hay CUIT manda el CUIT.
     */
    public function tipoDocumentoEfectivo(): TipoDocumento
    {
        if ($this->cuit === null) {
            return $this->documento === null
                ? TipoDocumento::SinIdentificar
                : $this->tipoDocumento;
        }

        return $this->cuit->esDePersona() && $this->condicionIva === CondicionIva::ConsumidorFinal
            ? TipoDocumento::Cuil
            : TipoDocumento::Cuit;
    }

    /**
     * El número a guardar, sin separadores.
     */
    public function numeroDocumento(): ?string
    {
        if ($this->cuit !== null) {
            return $this->cuit->numero();
        }

        if ($this->documento === null) {
            return null;
        }

        return preg_replace('/[\s.\-]/', '', $this->documento);
    }
}
